<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function pageUrl($p, $search, $typeId) {
    $qs = http_build_query(array_filter(['page' => $p, 'q' => $search, 'type_id' => $typeId], fn($x) => $x !== null && $x !== ''));
    return '/clients' . ($qs ? '?' . $qs : '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Clients — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Clients de la papeterie (<?= (int)$total ?>)</h1>
    <a href="/clients/create" class="btn btn-primary">+ Nouveau client</a>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <form method="get" action="/clients" class="row g-2 mb-4" data-debounced-search>
    <div class="col-md-6">
      <input type="text" name="q" class="form-control" placeholder="Rechercher par nom, prénom, email ou téléphone..." value="<?= e($search) ?>">
    </div>
    <div class="col-md-4">
      <select name="type_id" class="form-select">
        <option value="">Tous les types de clients</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= ((int)$typeId === (int)$t['id']) ? 'selected' : '' ?>>
            <?= e($t['libelle']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
    </div>
  </form>

  <?php if (empty($clients)): ?>
    <div class="alert alert-info text-center">
      Aucun client trouvé. <a href="/clients" class="alert-link">Réinitialiser les filtres</a> ou <a href="/clients/create" class="alert-link">ajouter un client</a>.
    </div>
  <?php else: ?>
    <div class="table-responsive bg-white shadow-sm rounded">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Nom / Prénom</th>
            <th>Type</th>
            <th>Téléphone</th>
            <th>Email</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($clients as $c): ?>
          <tr>
            <td><?= (int)$c['id'] ?></td>
            <td><strong><?= e($c['nom']) ?></strong> <?= e($c['prenom']) ?></td>
            <td><span class="badge bg-secondary"><?= e($c['type_libelle']) ?></span></td>
            <td><?= e($c['telephone'] ?: '—') ?></td>
            <td><?= e($c['email'] ?: '—') ?></td>
            <td class="text-end">
              <a href="/clients/<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">Détail</a>
              <a href="/clients/<?= (int)$c['id'] ?>/edit" class="btn btn-sm btn-outline-warning">Modifier</a>
              <a href="/clients/<?= (int)$c['id'] ?>/delete" class="btn btn-sm btn-outline-danger">Supprimer</a>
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
            <a class="page-link" href="<?= e(pageUrl(max(1, $page - 1), $search, $typeId)) ?>">Précédent</a>
          </li>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e(pageUrl($p, $search, $typeId)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(pageUrl(min($totalPages, $page + 1), $search, $typeId)) ?>">Suivant</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
<script src="/js/debounced-search.js" defer></script>
</body>
</html>