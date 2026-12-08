<?php require __DIR__ . '/../layout/header.php'; ?>

<h1 style="font-size:1.35rem; margin-bottom:1rem;">📦 Gestion des Articles & Stocks (CRUD)</h1>

<?php if (!empty($flash)): ?>
  <div class="kibo-card" style="background:#def7ec; color:#03543f; border-color:#84e1bc;">
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="kibo-card">
  <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">
    <?= $editProduit ? 'Modifier l’article : ' . e($editProduit['libelle']) : 'Ajouter un nouvel article' ?>
  </h2>
  <form method="post" action="<?= $editProduit ? '/produits/' . (int)$editProduit['id'] : '/produits' ?>" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem;">
    <div>
      <label style="font-size:0.8rem; font-weight:700;">Référence *</label>
      <input name="reference" class="form-control-kibo" required placeholder="PAP-005" value="<?= e($editProduit['reference'] ?? '') ?>">
    </div>
    <div>
      <label style="font-size:0.8rem; font-weight:700;">Libellé *</label>
      <input name="libelle" class="form-control-kibo" required placeholder="Classeur à levier A4" value="<?= e($editProduit['libelle'] ?? '') ?>">
    </div>
    <div>
      <label style="font-size:0.8rem; font-weight:700;">Catégorie *</label>
      <select name="categorie_id" class="form-control-kibo" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= ((int)($editProduit['categorie_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
            <?= e($c['libelle']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="font-size:0.8rem; font-weight:700;">Prix unitaire (Ar) *</label>
      <input type="number" step="100" name="prix_unitaire" class="form-control-kibo" required value="<?= e($editProduit['prix_unitaire'] ?? '1000') ?>">
    </div>
    <div>
      <label style="font-size:0.8rem; font-weight:700;">Stock *</label>
      <input type="number" name="stock" class="form-control-kibo" required value="<?= e($editProduit['stock'] ?? '10') ?>">
    </div>
    <div style="grid-column: 1 / -1;">
      <label style="font-size:0.8rem; font-weight:700;">Description</label>
      <input name="description" class="form-control-kibo" value="<?= e($editProduit['description'] ?? '') ?>">
    </div>
    <div style="grid-column: 1 / -1; display:flex; gap:0.5rem;">
      <button type="submit" class="btn-kibo btn-kibo-primary"><?= $editProduit ? 'Enregistrer modifications' : 'Créer l’article' ?></button>
      <?php if ($editProduit): ?>
        <a href="/produits/manage" class="btn-kibo btn-kibo-outline">Annuler</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="kibo-card" style="overflow-x:auto;">
  <table class="kibo-table">
    <thead>
      <tr>
        <th>Réf.</th>
        <th>Article</th>
        <th>Catégorie</th>
        <th>Prix</th>
        <th>Stock</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($produits as $p): ?>
        <tr>
          <td><strong><?= e($p['reference']) ?></strong></td>
          <td><?= e($p['libelle']) ?></td>
          <td><?= e($p['categorie_libelle']) ?></td>
          <td><?= number_format((float)$p['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
          <td><?= (int)$p['stock'] ?></td>
          <td style="display:flex; gap:0.4rem;">
            <a href="/produits/manage?edit=<?= (int)$p['id'] ?>" class="btn-kibo btn-kibo-outline">Modifier</a>
            <form method="post" action="/produits/<?= (int)$p['id'] ?>/delete" onsubmit="return confirm('Supprimer cet article ?');">
              <button type="submit" class="btn-kibo btn-kibo-primary">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>