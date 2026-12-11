<?php require __DIR__ . '/../layout/header.php'; ?>

<nav aria-label="Fil d'Ariane" style="margin-bottom:0.85rem; font-size:0.88rem; color:var(--kibo-muted);">
  <a href="/">Catalogue</a> &rsaquo;
  <span><?= e($produit['categorie_libelle']) ?></span> &rsaquo;
  <span><?= e($produit['libelle']) ?></span>
</nav>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0;"><?= e($produit['libelle']) ?></h1>
    <small>Référence : <?= e($produit['reference']) ?></small>
  </div>
  <a href="/" class="btn-kibo btn-kibo-outline">Retour au catalogue</a>
</div>

<section class="kibo-card" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.5rem;">
  <div>
    <?php foreach ($images as $image): ?>
      <img src="<?= e($image['chemin_image']) ?>"
           alt="<?= e($image['alt_texte'] ?: $produit['libelle']) ?>"
           style="display:block; width:100%; max-height:360px; object-fit:contain; margin-bottom:0.75rem;">
    <?php endforeach; ?>
  </div>
  <div>
    <p><strong>Catégorie :</strong> <?= e($produit['categorie_libelle']) ?></p>
    <p><?= nl2br(e($produit['description'] ?: 'Aucune description disponible.')) ?></p>
    <p style="font-size:1.4rem; font-weight:800; color:var(--kibo-primary);">
      <?= number_format((float)$produit['prix_unitaire'], 0, ',', ' ') ?> Ar
    </p>
    <p><?= (int)$produit['stock'] > 0 ? 'En stock : ' . (int)$produit['stock'] : 'Rupture de stock' ?></p>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
