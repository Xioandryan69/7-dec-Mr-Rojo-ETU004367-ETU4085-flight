document.addEventListener("DOMContentLoaded", () => {
  const drawer = document.getElementById("cartDrawer");
  const backdrop = document.getElementById("cartBackdrop");
  const openCartBtn = document.getElementById("openCartBtn");
  const closeCartBtn = document.getElementById("closeCartBtn");
  const headerCartCount = document.getElementById("headerCartCount");
  const cartItemsContainer = document.getElementById("cartItemsContainer");
  const cartTotalAmount = document.getElementById("cartTotalAmount");
  const toastEl = document.getElementById("kiboToast");
  const bulkBtn = document.getElementById("bulkAddSelectedBtn");
  const selectedCardsCount = document.getElementById("selectedCardsCount");

  // Sidebar mobile toggle
  const toggleSidebarBtn = document.getElementById("toggleSidebarBtn");
  const kiboSidebar = document.getElementById("kiboSidebar");
  if (toggleSidebarBtn && kiboSidebar) {
    toggleSidebarBtn.addEventListener("click", () => kiboSidebar.classList.toggle("open"));
  }

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.style.display = "block";
    clearTimeout(toastEl._timer);
    toastEl._timer = setTimeout(() => { toastEl.style.display = "none"; }, 3200);
  }

  function toggleCart(open) {
    if (!drawer || !backdrop) return;
    drawer.classList.toggle("open", open);
    backdrop.classList.toggle("open", open);
  }

  if (openCartBtn) openCartBtn.addEventListener("click", () => { loadCart(); toggleCart(true); });
  if (closeCartBtn) closeCartBtn.addEventListener("click", () => toggleCart(false));
  if (backdrop) backdrop.addEventListener("click", () => toggleCart(false));

  function formatAr(n) {
    return new Intl.NumberFormat("fr-FR").format(Math.round(n)) + " Ar";
  }

  function renderCart(data) {
    if (headerCartCount) headerCartCount.textContent = data.count || 0;
    if (cartTotalAmount) cartTotalAmount.textContent = formatAr(data.total || 0);
    if (!cartItemsContainer) return;

    if (!data.items || data.items.length === 0) {
      cartItemsContainer.innerHTML = `<p style="color:var(--kibo-muted); text-align:center; margin-top:2rem;">Votre panier est vide (0 article).</p>`;
      return;
    }

    cartItemsContainer.innerHTML = data.items.map(item => `
      <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 0; border-bottom:1px solid var(--kibo-border);">
        <div>
          <div style="font-weight:700; font-size:0.9rem;">${item.libelle}</div>
          <small style="color:var(--kibo-muted);">${item.quantite} × ${formatAr(item.prix_unitaire)}</small>
        </div>
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <strong>${formatAr(item.quantite * item.prix_unitaire)}</strong>
          <button type="button" class="remove-cart-item" data-id="${item.produit_id}" style="background:#fee2e2; color:#991b1b; border:none; border-radius:4px; padding:0.2rem 0.5rem; cursor:pointer;">✕</button>
        </div>
      </div>
    `).join("");

    document.querySelectorAll(".remove-cart-item").forEach(btn => {
      btn.addEventListener("click", async () => {
        const res = await fetch("/api/cart/remove", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ produit_id: btn.dataset.id })
        });
        renderCart(await res.json());
      });
    });
  }

  async function loadCart() {
    try {
      const res = await fetch("/api/cart");
      if (res.ok) renderCart(await res.json());
    } catch (_) {}
  }

  async function addItemsToCart(items) {
    const res = await fetch("/api/cart/add-multiple", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ items })
    });
    const data = await res.json();
    if (data.ok) {
      renderCart(data);
      showToast(`🛒 Panier mis à jour (${data.count} article(s))`);
    }
  }

  // 1. Bouton "Commander" individuel sur chaque produit
  document.querySelectorAll(".add-single-cart-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      const card = btn.closest(".product-card");
      const qtyInput = card.querySelector(".product-qty");
      const quantite = parseInt(qtyInput?.value || "1", 10);
      addItemsToCart([{ produit_id: parseInt(btn.dataset.id, 10), quantite }]);
    });
  });

  // 2. Sélection multiple via checkboxes sur les cartes produits
  const checkboxes = document.querySelectorAll(".bulk-select-cb");
  function updateBulkUI() {
    const checked = Array.from(checkboxes).filter(cb => cb.checked);
    checkboxes.forEach(cb => cb.closest(".product-card")?.classList.toggle("selected-bulk", cb.checked));
    if (bulkBtn && selectedCardsCount) {
      selectedCardsCount.textContent = checked.length;
      bulkBtn.style.display = checked.length > 0 ? "inline-flex" : "none";
    }
  }
  checkboxes.forEach(cb => cb.addEventListener("change", updateBulkUI));

  if (bulkBtn) {
    bulkBtn.addEventListener("click", async () => {
      const items = Array.from(checkboxes)
        .filter(cb => cb.checked)
        .map(cb => {
          const card = cb.closest(".product-card");
          const qte = parseInt(card.querySelector(".product-qty")?.value || "1", 10);
          return { produit_id: parseInt(cb.value, 10), quantite: qte };
        });

      await addItemsToCart(items);
      checkboxes.forEach(cb => { cb.checked = false; });
      updateBulkUI();
      toggleCart(true);
    });
  }

  // 3. Vider panier
  const clearCartBtn = document.getElementById("clearCartBtn");
  if (clearCartBtn) {
    clearCartBtn.addEventListener("click", async () => {
      const res = await fetch("/api/cart/remove", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ clear: true })
      });
      renderCart(await res.json());
      showToast("Panier vidé.");
    });
  }

  // 4. Validation AJAX de la commande multiple
  const submitMultiOrderBtn = document.getElementById("submitMultiOrderBtn");
  if (submitMultiOrderBtn) {
    submitMultiOrderBtn.addEventListener("click", async () => {
      const clientId = document.getElementById("checkoutClientId")?.value;
      if (!clientId) {
        showToast(" Veuillez choisir un client destinataire.");
        return;
      }

      submitMultiOrderBtn.disabled = true;
      try {
        const res = await fetch("/api/orders/checkout-multiple", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ client_id: parseInt(clientId, 10) })
        });
        const data = await res.json();
        if (data.ok) {
          showToast(" " + data.message);
          toggleCart(false);
          setTimeout(() => window.location.reload(), 1200);
        } else {
          showToast(" " + (data.message || "Erreur lors de la commande."));
        }
      } finally {
        submitMultiOrderBtn.disabled = false;
      }
    });
  }

  loadCart();
});