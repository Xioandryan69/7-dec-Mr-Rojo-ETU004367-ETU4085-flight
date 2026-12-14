<?php
$pageTitle = 'Nouvelle commande — Papeterie Kibo-Style';
$values = $values ?? ['client_id' => '', 'produit_id' => [], 'quantite' => []];
$productValues = $values['produit_id'] ?? [];
$quantityValues = $values['quantite'] ?? [];
require __DIR__ . '/../layout/header.php';
?>

<nav aria-label="Fil d'Ariane" style="margin-bottom:0.85rem; font-size:0.88rem; color:var(--kibo-muted);">
  <a href="/">Accueil</a> &rsaquo; <a href="/commandes">Commandes</a> &rsaquo; <span>Nouvelle commande</span>
</nav>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0;">Saisir une commande</h1>
    <small>Les lignes répétées d'un même produit seront regroupées.</small>
  </div>
  <a href="/commandes" class="btn-kibo btn-kibo-outline">Retour aux commandes</a>
</div>

<?php if (!empty($error)): ?>
  <div class="kibo-card" role="alert" style="background:#fee2e2; color:#991b1b; border-color:#fca5a5;">
    <?= e($error) ?>
  </div>
<?php endif; ?>

<form method="post" action="/commandes" data-order-form data-disable-on-submit class="kibo-card">
  <div style="max-width:42rem;">
    <label for="client_id" style="font-size:0.9rem; font-weight:700; display:block; margin-bottom:0.35rem;">
      Client *
    </label>
    <select id="client_id" name="client_id" class="form-control-kibo" required>
      <option value="">-- Choisir un client --</option>
      <?php foreach ($clients as $client): ?>
        <option value="<?= (int) $client['id'] ?>"
          <?= (string) ($values['client_id'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>>
          <?= e($client['nom']) ?> <?= e($client['prenom']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if (empty($clients)): ?>
      <p role="status" style="margin:0.4rem 0 0; color:var(--kibo-muted);">Aucun client actif n'est disponible.</p>
    <?php endif; ?>
  </div>

  <h2 style="font-size:1rem; margin:1.5rem 0 0.65rem;">Lignes de commande</h2>
  <?php if (empty($produits)): ?>
    <p role="status">Aucun produit actif n'est disponible pour une commande.</p>
  <?php else: ?>
    <?php for ($i = 0; $i < 3; $i++):
      $productValue = $productValues[$i] ?? '';
      $quantityValue = $quantityValues[$i] ?? '';
    ?>
      <div class="order-form-line" style="display:grid; grid-template-columns:minmax(0, 2fr) minmax(7rem, 1fr); gap:0.65rem; margin-bottom:0.7rem;">
        <div>
          <label for="produit_id_<?= $i ?>" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:0.25rem;">
            Produit — ligne <?= $i + 1 ?>
          </label>
          <select id="produit_id_<?= $i ?>" name="produit_id[]" class="form-control-kibo" data-order-product>
            <option value="">-- Choisir un produit --</option>
            <?php foreach ($produits as $produit): ?>
              <option value="<?= (int) $produit['id'] ?>"
                <?= (string) $productValue === (string) $produit['id'] ? 'selected' : '' ?>
                <?= (int) $produit['stock'] <= 0 ? 'disabled' : '' ?>>
                [<?= e($produit['reference']) ?>] <?= e($produit['libelle']) ?> —
                <?= e(number_format((float) $produit['prix_unitaire'], 0, ',', ' ')) ?> Ar
                (stock : <?= (int) $produit['stock'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="quantite_<?= $i ?>" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:0.25rem;">
            Quantité
          </label>
          <input id="quantite_<?= $i ?>" type="number" name="quantite[]" min="1"
            value="<?= e($quantityValue) ?>" class="form-control-kibo" data-order-quantity>
        </div>
      </div>
    <?php endfor; ?>
  <?php endif; ?>

  <div style="display:flex; justify-content:space-between; gap:0.65rem; flex-wrap:wrap; margin-top:1.5rem;">
    <a href="/commandes" class="btn-kibo btn-kibo-outline">Annuler</a>
    <button type="submit" class="btn-kibo btn-kibo-success"
      <?= empty($clients) || empty($produits) ? 'disabled' : '' ?>>
      Valider la commande
    </button>
  </div>
</form>

<script>
document.querySelectorAll("form[data-order-form]").forEach((form) => {
  const rows = Array.from(form.querySelectorAll(".order-form-line"));

  function clearLineErrors(row) {
    row.querySelector("[data-order-product]")?.setCustomValidity("");
    row.querySelector("[data-order-quantity]")?.setCustomValidity("");
  }

  rows.forEach((row) => {
    row.addEventListener("input", () => clearLineErrors(row));
    row.addEventListener("change", () => clearLineErrors(row));
  });

  form.addEventListener("submit", (event) => {
    let firstInvalidField = null;

    rows.forEach((row) => {
      clearLineErrors(row);
      const product = row.querySelector("[data-order-product]");
      const quantity = row.querySelector("[data-order-quantity]");
      if (!product || !quantity || Boolean(product.value) === Boolean(quantity.value)) return;

      const invalidField = product.value ? quantity : product;
      invalidField.setCustomValidity("Renseignez le produit et sa quantité pour cette ligne.");
      firstInvalidField ??= invalidField;
    });

    if (firstInvalidField) {
      event.preventDefault();
      firstInvalidField.reportValidity();
    }
  });
});
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
