</main>
</div>

<!-- DRAWER PANIER & COMMANDE MULTIPLE -->
<div class="cart-backdrop" id="cartBackdrop" aria-hidden="true"></div>
<aside class="cart-drawer" id="cartDrawer" aria-labelledby="cartDrawerTitle" aria-hidden="true" inert>
  <div style="padding:1rem 1.25rem; background:var(--kibo-dark); color:#fff; display:flex; justify-content:space-between; align-items:center;">
    <h3 id="cartDrawerTitle" style="font-size:1.1rem; margin:0;">🛒 Panier & Commande Multiple</h3>
    <button type="button" id="closeCartBtn" aria-label="Fermer le panier" style="background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer;">&times;</button>
  </div>

  <div id="cartItemsContainer" style="flex:1; overflow-y:auto; padding:1rem;" aria-live="polite" aria-busy="true">
    <p class="cart-message" role="status">Chargement du panier…</p>
  </div>

  <div style="padding:1rem; border-top:1px solid var(--kibo-border); background:#f8fafc;">
    <div style="display:flex; justify-content:space-between; font-weight:800; font-size:1.1rem; margin-bottom:0.75rem;">
      <span>Total TTC :</span>
      <span id="cartTotalAmount" style="color:var(--kibo-primary);">0 Ar</span>
    </div>

    <?php if (AuthService::isLoggedIn()): ?>
      <div style="margin-bottom:0.75rem;">
        <label for="checkoutClientId" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:0.25rem;">Client destinataire *</label>
        <select id="checkoutClientId" class="form-control-kibo">
          <option value="">-- Sélectionner un client --</option>
          <?php
            $clientList = (new ClientRepository(Flight::db()))->findPaginated(100, 0);
            foreach ($clientList as $cl):
          ?>
            <option value="<?= (int)$cl['id'] ?>"><?= e($cl['nom'] . ' ' . ($cl['prenom'] ?? '')) ?> (<?= e($cl['type_libelle']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="button" id="submitMultiOrderBtn" class="btn-kibo btn-kibo-success" style="width:100%; justify-content:center; padding:0.7rem;" disabled>
        ✅ Valider la commande multiple
      </button>
    <?php else: ?>
      <div style="background:#fff3cd; color:#856404; padding:0.65rem; border-radius:8px; font-size:0.85rem; margin-bottom:0.6rem;">
        Vous naviguez en tant que <strong>Visiteur</strong>. Connectez-vous pour enregistrer la commande en base.
      </div>
      <a href="/login" class="btn-kibo btn-kibo-primary" style="width:100%; justify-content:center;">Se connecter pour commander</a>
    <?php endif; ?>

    <button type="button" id="clearCartBtn" class="btn-kibo btn-kibo-outline" style="width:100%; justify-content:center; margin-top:0.5rem;" disabled>
      Vider le panier
    </button>
  </div>
</aside>

<div class="kibo-toast" id="kiboToast" role="status" aria-live="polite"></div>

<footer class="kibo-footer">
  <div class="footer-grid">
    <div>
      <h4 style="color:#fff; margin-bottom:0.5rem;">KIBO PAPETERIE</h4>
      <p style="font-size:0.85rem;">Fournitures scolaires, bureautique, papier A4/A3 et beaux-arts à Antananarivo.</p>
    </div>
    <div>
      <h4 style="color:#fff; margin-bottom:0.5rem;">Accès Rapide</h4>
      <ul style="list-style:none; font-size:0.85rem; line-height:1.8;">
        <li><a href="/">Catalogue produits</a></li>
        <li><a href="/login">Espace Connexion</a></li>
        <li><a href="/register">Créer un compte visiteur</a></li>
      </ul>
    </div>
    <div>
      <h4 style="color:#fff; margin-bottom:0.5rem;">Projet FlightPHP</h4>
      <p style="font-size:0.85rem;">ETU004367 & ETU004085 — Architecture MVC & SQLite Offline-First.</p>
    </div>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> Papeterie Kibo-Style — Tous droits réservés.
  </div>
</footer>

<script src="/js/shop-cart.js" defer></script>
<script src="/js/debounced-search.js" defer></script>
<script src="/js/form-submit.js" defer></script>
</body>
</html>