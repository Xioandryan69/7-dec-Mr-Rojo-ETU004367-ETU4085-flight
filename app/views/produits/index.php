<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function buildProdUrl(array $overrides, string $search, ?int $catId, string $sort, string $dir, int $page): string {
    $params = array_merge([
        'q' => $search,
        'categorie_id' => $catId,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
    ], $overrides);

    $cleaned = array_filter($params, fn($v) => $v !== null && $v !== '');
    $qs = http_build_query($cleaned);
    return '/produits' . ($qs ? '?' . $qs : '');
}

function sortLink(string $col, string $label, string $currentSort, string $currentDir, string $search, ?int $catId, int $page): string {
    $nextDir = ($currentSort === $col && strtoupper($currentDir) === 'ASC') ? 'DESC' : 'ASC';
    $arrow = ($currentSort === $col) ? (strtoupper($currentDir) === 'ASC' ? ' ▲' : ' ▼') : '';
    $url = buildProdUrl(['sort' => $col, 'dir' => $nextDir, 'page' => 1], $search, $catId, $currentSort, $currentDir, $page);
    return '<a href="' . e($url) . '" class="text-decoration-none text-dark">' . e($label) . $arrow . '</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Produits — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="h3 mb-0">Catalogue papeterie (<?= (int)$total ?>)</h1>
      <small class="text-muted">Rôle : <?= e($role ?? 'Utilisateur') ?></small>
    </div>
    <div class="d-flex gap-2">
      <a href="/clients" class="btn btn-outline-primary">Clients</a>
      <a href="/commandes" class="btn btn-outline-success">Commandes</a>
      <?php if (in_array(($role ?? ''), ['Gestionnaire', 'Administrateur'], true)): ?>
        <a href="/dashboard" class="btn btn-outline-secondary">Tableau de bord</a>
      <?php endif; ?>
      <a href="/logout" class="btn btn-outline-danger">Déconnexion</a>
    </div>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <form method="get" action="/produits" class="row g-2 mb-4" data-debounced-search>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <div class="col-md-6">
      <input type="text" name="q" class="form-control" placeholder="Rechercher par référence, libellé ou description..." value="<?= e($search) ?>">
    </div>
    <div class="col-md-4">
      <select name="categorie_id" class="form-select">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= ((int)$categorieId === (int)$cat['id']) ? 'selected' : '' ?>>
            <?= e($cat['libelle']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-primary">Filtrer</button>
    </div>
  </form>

  <?php if (empty($produits)): ?>
    <div class="alert alert-info text-center">
      Aucun produit ne correspond à votre recherche.
      <a href="/produits" class="alert-link">Réinitialiser</a>
    </div>
  <?php else: ?>
    <div class="table-responsive bg-white shadow-sm rounded">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Réf.</th>
            <th><?= sortLink('libelle', 'Article', $sort, $dir, $search, $categorieId, $page) ?></th>
            <th>Catégorie</th>
            <th class="text-end"><?= sortLink('prix_unitaire', 'Prix unitaire', $sort, $dir, $search, $categorieId, $page) ?></th>
            <th class="text-end"><?= sortLink('stock', 'Stock', $sort, $dir, $search, $categorieId, $page) ?></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($produits as $p): ?>
          <tr>
            <td><code><?= e($p['reference']) ?></code></td>
            <td>
              <strong><?= e($p['libelle']) ?></strong>
              <?php if (!empty($p['description'])): ?>
                <div class="small text-muted"><?= e($p['description']) ?></div>
              <?php endif; ?>
            </td>
            <td><span class="badge bg-secondary"><?= e($p['categorie_libelle']) ?></span></td>
            <td class="text-end"><?= e(number_format((float)$p['prix_unitaire'], 0, ',', ' ')) ?> Ar</td>
            <td class="text-end">
              <?php $stock = (int)$p['stock']; ?>
              <span class="badge <?= $stock <= 10 ? 'bg-danger' : 'bg-success' ?>"><?= $stock ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="mt-3">
        <ul class="pagination justify-content-center">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(buildProdUrl(['page' => max(1, $page - 1)], $search, $categorieId, $sort, $dir, $page)) ?>">Précédent</a>
          </li>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e(buildProdUrl(['page' => $p], $search, $categorieId, $sort, $dir, $page)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(buildProdUrl(['page' => min($totalPages, $page + 1)], $search, $categorieId, $sort, $dir, $page)) ?>">Suivant</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
<script src="/js/debounced-search.js" defer></script>
</body>
</html>