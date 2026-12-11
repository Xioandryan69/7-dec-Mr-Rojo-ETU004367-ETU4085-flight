<?php
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
function cmdPageUrl(int $p, string $search, string $statut): string {
    $qs = http_build_query(array_filter(['page' => $p, 'q' => $search, 'statut' => $statut], fn($v) => $v !== ''));
    return '/commandes' . ($qs ? '?' . $qs : '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Commandes — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Commandes (<?= (int)$total ?>)</h1>
    <div class="d-flex gap-2">
      <a href="/clients" class="btn btn-outline-primary">Clients</a>
      <a href="/produits" class="btn btn-outline-secondary">Produits</a>
      <?php if (in_array(($role ?? ''), ['Gestionnaire', 'Administrateur'], true)): ?>
        <a href="/dashboard" class="btn btn-outline-dark">Tableau de bord</a>
      <?php endif; ?>
      <a href="/commandes/create" class="btn btn-success">+ Nouvelle commande</a>
    </div>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <form method="get" action="/commandes" class="row g-2 mb-4" data-debounced-search>
    <div class="col-md-6">
      <input type="text" name="q" class="form-control" placeholder="Rechercher par numéro de commande ou client..." value="<?= e($search) ?>">
    </div>
    <div class="col-md-4">
      <select name="statut" class="form-select">
        <option value="">Tous les statuts</option>
        <?php foreach (['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'] as $st): ?>
          <option value="<?= $st ?>" <?= $statut === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-primary">Filtrer</button>
    </div>
  </form>

  <?php if (empty($commandes)): ?>
    <div class="alert alert-info text-center">
      Aucune commande enregistrée. <a href="/commandes/create" class="alert-link">Créer une commande</a>.
    </div>
  <?php else: ?>
    <div class="table-responsive bg-white shadow-sm rounded">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Date</th>
            <th>Statut</th>
            <th class="text-center">Articles</th>
            <th class="text-end">Total TTC</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $cmd): ?>
          <tr>
            <td><a href="/commandes/<?= (int)$cmd['id'] ?>"><strong><?= e($cmd['numero_commande']) ?></strong></a></td>
            <td><?= e($cmd['client_nom']) ?> <?= e($cmd['client_prenom']) ?></td>
            <td><?= e($cmd['date_commande']) ?></td>
            <td><span class="badge bg-info text-dark"><?= e($cmd['statut']) ?></span></td>
            <td class="text-center"><?= (int)$cmd['nb_lignes'] ?></td>
            <td class="text-end"><strong><?= e(number_format((float)$cmd['total_ttc'], 0, ',', ' ')) ?> Ar</strong></td>
            <td><a class="btn btn-sm btn-outline-primary" href="/commandes/<?= (int)$cmd['id'] ?>">Détail</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="mt-3">
        <ul class="pagination justify-content-center">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(cmdPageUrl(max(1, $page - 1), $search, $statut)) ?>">Précédent</a>
          </li>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e(cmdPageUrl($p, $search, $statut)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(cmdPageUrl(min($totalPages, $page + 1), $search, $statut)) ?>">Suivant</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
<script src="/js/debounced-search.js" defer></script>
</body>
</html>