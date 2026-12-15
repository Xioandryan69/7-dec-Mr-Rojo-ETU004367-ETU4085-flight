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
  const clearCartBtn = document.getElementById("clearCartBtn");
  const submitMultiOrderBtn = document.getElementById("submitMultiOrderBtn");
  const checkoutClientId = document.getElementById("checkoutClientId");

  let cartLoading = false;
  let checkoutLoading = false;
  let cartLoadRequest = null;
  let cartHasItems = false;

  const toggleSidebarBtn = document.getElementById("toggleSidebarBtn");
  const kiboSidebar = document.getElementById("kiboSidebar");
  if (toggleSidebarBtn && kiboSidebar) {
    toggleSidebarBtn.addEventListener("click", () => {
      const isOpen = kiboSidebar.classList.toggle("open");
      toggleSidebarBtn.setAttribute("aria-expanded", String(isOpen));
    });
  }

  function showToast(message, type = "info") {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.dataset.type = type;
    toastEl.setAttribute("role", type === "error" ? "alert" : "status");
    toastEl.setAttribute("aria-live", type === "error" ? "assertive" : "polite");
    toastEl.style.display = "block";
    clearTimeout(toastEl._timer);
    toastEl._timer = setTimeout(() => { toastEl.style.display = "none"; }, 4000);
  }

  function showCartMessage(message, type = "status") {
    if (!cartItemsContainer) return;
    const text = document.createElement("p");
    text.className = `cart-message cart-message-${type}`;
    text.setAttribute("role", type === "error" ? "alert" : "status");
    text.textContent = message;
    cartItemsContainer.replaceChildren(text);
  }

  function updateCartControls() {
    if (clearCartBtn) clearCartBtn.disabled = cartLoading || !cartHasItems;
    if (submitMultiOrderBtn) {
      submitMultiOrderBtn.disabled = cartLoading || checkoutLoading || !cartHasItems;
    }
  }

  function toggleCart(open) {
    if (!drawer || !backdrop) return;
    drawer.classList.toggle("open", open);
    backdrop.classList.toggle("open", open);
    drawer.setAttribute("aria-hidden", String(!open));
    drawer.inert = !open;
    backdrop.setAttribute("aria-hidden", String(!open));
    openCartBtn?.setAttribute("aria-expanded", String(open));
    if (open) {
      closeCartBtn?.focus();
      void loadCart();
    }
    else openCartBtn?.focus();
  }

  if (openCartBtn) openCartBtn.addEventListener("click", () => toggleCart(true));
  if (closeCartBtn) closeCartBtn.addEventListener("click", () => toggleCart(false));
  if (backdrop) backdrop.addEventListener("click", () => toggleCart(false));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && drawer?.classList.contains("open")) toggleCart(false);
  });

  function formatAr(value) {
    const amount = Number(value);
    return new Intl.NumberFormat("fr-FR").format(Number.isFinite(amount) ? Math.round(amount) : 0) + " Ar";
  }

  function renderCart(data) {
    if (!Array.isArray(data.items)) throw new Error("Les articles reçus pour le panier sont invalides.");

    cartHasItems = data.items.length > 0;
    if (headerCartCount) headerCartCount.textContent = String(Number(data.count) || 0);
    if (cartTotalAmount) cartTotalAmount.textContent = formatAr(data.total);
    updateCartControls();
    if (!cartItemsContainer) return;

    if (!cartHasItems) {
      showCartMessage("Votre panier est vide (0 article).");
      return;
    }

    const rows = data.items.map((item) => {
      const quantity = Number(item.quantite) || 0;
      const price = Number(item.prix_unitaire) || 0;
      const row = document.createElement("div");
      row.className = "cart-item";

      const details = document.createElement("div");
      const name = document.createElement("div");
      name.className = "cart-item-name";
      name.textContent = String(item.libelle ?? "Article");
      const summary = document.createElement("small");
      summary.textContent = `${quantity} × ${formatAr(price)}`;
      details.append(name, summary);

      const actions = document.createElement("div");
      actions.className = "cart-item-actions";
      const subtotal = document.createElement("strong");
      subtotal.textContent = formatAr(quantity * price);
      const removeButton = document.createElement("button");
      removeButton.type = "button";
      removeButton.className = "cart-remove-btn";
      removeButton.dataset.removeProduct = String(item.produit_id);
      removeButton.setAttribute("aria-label", `Retirer ${String(item.libelle ?? "cet article")} du panier`);
      removeButton.textContent = "Retirer";
      actions.append(subtotal, removeButton);

      row.append(details, actions);
      return row;
    });
    cartItemsContainer.replaceChildren(...rows);
  }

  async function requestJson(url, options) {
    const response = await fetch(url, options);
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error("Le serveur a renvoyé une réponse illisible.");
    }
    if (!data || typeof data !== "object") {
      throw new Error("Le serveur a renvoyé une réponse invalide.");
    }
    if (!response.ok || data.ok === false) {
      throw new Error(data.message || `La requête a échoué (${response.status}).`);
    }
    return data;
  }

  async function postJson(url, payload) {
    return requestJson(url, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
  }

  function reportActionError(error) {
    const message = error instanceof Error ? error.message : "Une erreur est survenue. Réessayez.";
    showToast(message, "error");
  }

  async function withBusyButton(button, pendingLabel, action) {
    if (!button || button.disabled) return false;
    const previousLabel = button.getAttribute("aria-label");
    button.disabled = true;
    button.setAttribute("aria-busy", "true");
    button.setAttribute("aria-label", pendingLabel);
    try {
      await action();
      return true;
    } catch (error) {
      reportActionError(error);
      return false;
    } finally {
      button.disabled = false;
      button.removeAttribute("aria-busy");
      if (previousLabel === null) button.removeAttribute("aria-label");
      else button.setAttribute("aria-label", previousLabel);
      updateCartControls();
    }
  }

  async function loadCart() {
    if (!cartItemsContainer) return;
    if (cartLoadRequest) return cartLoadRequest;

    cartLoading = true;
    cartItemsContainer.setAttribute("aria-busy", "true");
    showCartMessage("Chargement du panier…");
    updateCartControls();
    cartLoadRequest = (async () => {
      try {
        renderCart(await requestJson("/api/cart"));
      } catch (error) {
        cartHasItems = false;
        const message = error instanceof Error ? error.message : "Impossible de charger le panier.";
        showCartMessage(`${message} Fermez puis rouvrez le panier pour réessayer.`, "error");
        showToast(message, "error");
      } finally {
        cartLoading = false;
        cartItemsContainer.removeAttribute("aria-busy");
        updateCartControls();
        cartLoadRequest = null;
      }
    })();
    return cartLoadRequest;
  }

  async function addItemsToCart(items) {
    const data = await postJson("/api/cart/add-multiple", { items });
    renderCart(data);
    showToast(`Panier actualisé : ${Number(data.count) || 0} article(s).`, "success");
  }

  function getProductItem(card, productId) {
    const quantityInput = card?.querySelector(".product-qty");
    if (!quantityInput || !quantityInput.reportValidity()) return null;
    const quantity = Number(quantityInput.value);
    if (!Number.isSafeInteger(quantity) || quantity < 1) {
      quantityInput.setCustomValidity("Saisissez une quantité entière supérieure à zéro.");
      quantityInput.reportValidity();
      quantityInput.addEventListener("input", () => quantityInput.setCustomValidity(""), { once: true });
      return null;
    }
    return { produit_id: Number(productId), quantite: quantity };
  }

  document.querySelectorAll(".add-single-cart-btn").forEach((button) => {
    button.addEventListener("click", () => {
      const card = button.closest(".product-card");
      const item = getProductItem(card, button.dataset.id);
      if (!item) return;
      void withBusyButton(button, "Ajout au panier…", () => addItemsToCart([item]));
    });
  });

  const checkboxes = document.querySelectorAll(".bulk-select-cb");
  function updateBulkUI() {
    const checked = Array.from(checkboxes).filter((checkbox) => checkbox.checked);
    checkboxes.forEach((checkbox) => {
      checkbox.closest(".product-card")?.classList.toggle("selected-bulk", checkbox.checked);
    });
    if (bulkBtn && selectedCardsCount) {
      selectedCardsCount.textContent = String(checked.length);
      bulkBtn.style.display = checked.length > 0 ? "inline-flex" : "none";
    }
  }
  checkboxes.forEach((checkbox) => checkbox.addEventListener("change", updateBulkUI));

  if (bulkBtn) {
    bulkBtn.addEventListener("click", () => {
      const items = [];
      for (const checkbox of checkboxes) {
        if (!checkbox.checked) continue;
        const item = getProductItem(checkbox.closest(".product-card"), checkbox.value);
        if (!item) return;
        items.push(item);
      }
      if (items.length === 0) {
        showToast("Sélectionnez au moins un produit.", "error");
        return;
      }
      void withBusyButton(bulkBtn, "Ajout de la sélection…", async () => {
        await addItemsToCart(items);
        checkboxes.forEach((checkbox) => { checkbox.checked = false; });
        updateBulkUI();
        toggleCart(true);
      });
    });
  }

  if (cartItemsContainer) {
    cartItemsContainer.addEventListener("click", async (event) => {
      const target = event.target;
      if (!(target instanceof Element)) return;
      const button = target.closest("[data-remove-product]");
      if (!button) return;
      await withBusyButton(button, "Suppression…", async () => {
        renderCart(await postJson("/api/cart/remove", {
          produit_id: button.dataset.removeProduct,
        }));
        showToast("Article retiré du panier.", "success");
      });
    });
  }

  if (clearCartBtn) {
    clearCartBtn.addEventListener("click", () => {
      void withBusyButton(clearCartBtn, "Vidage…", async () => {
        renderCart(await postJson("/api/cart/remove", { clear: true }));
        showToast("Panier vidé.", "success");
      });
    });
  }

  if (submitMultiOrderBtn) {
    submitMultiOrderBtn.addEventListener("click", () => {
      if (!checkoutClientId?.value) {
        showToast("Veuillez choisir un client destinataire.", "error");
        checkoutClientId?.focus();
        return;
      }

      void withBusyButton(submitMultiOrderBtn, "Validation de la commande…", async () => {
        checkoutLoading = true;
        updateCartControls();
        try {
          const data = await postJson("/api/orders/checkout-multiple", {
            client_id: Number(checkoutClientId.value),
          });
          showToast(data.message || "Commande enregistrée.", "success");
          toggleCart(false);
          setTimeout(() => window.location.reload(), 1200);
        } finally {
          checkoutLoading = false;
          updateCartControls();
        }
      });
    });
  }

  void loadCart();
});
