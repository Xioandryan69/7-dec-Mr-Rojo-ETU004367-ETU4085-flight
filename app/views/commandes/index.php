<?php
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
function cmdPageUrl(int $p, string $search, string $statut): string {
    $qs = http_build_query(array_filter(['page' => $p, 'q' => $search, 'statut' => $statut], fn($v) => $v !== ''));
    return '/commandes' . ($qs ? '?' . $qs : '');
}
$pageTitle = 'Commandes — Papeterie Kibo-Style';
require __DIR__ . '/../layout/header.php';
?>

<div class="kibo-toolbar">
  <h1 style="font-size:1.35rem; margin:0;">Commandes (<?= (int) $total ?>)</h1>
    <div class="d-flex gap-2">
      <a href="/clients" class="btn-kibo btn-kibo-outline">Clients</a>
      <a href="/produits" class="btn-kibo btn-kibo-outline">Produits</a>
      <?php if (in_array(($role ?? ''), ['Gestionnaire', 'Administrateur'], true)): ?>
        <a href="/dashboard" class="btn-kibo btn-kibo-outline">Tableau de bord</a>
      <?php endif; ?>
      <a href="/commandes/create" class="btn-kibo btn-kibo-success">+ Nouvelle commande</a>
    </div>
</div>

<?php if (!empty($flash)): ?>
  <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
  <div class="kibo-card" role="<?= $isErr ? 'alert' : 'status' ?>"
       style="background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>;">
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>

  <form method="get" action="/commandes" class="kibo-card row g-2" data-debounced-search>
    <div class="col-md-6">
      <label for="order-search" class="visually-hidden">Rechercher une commande</label>
      <input id="order-search" type="search" name="q" class="form-control-kibo" placeholder="Rechercher par numéro de commande ou client..." value="<?= e($search) ?>">
    </div>
    <div class="col-md-4">
      <label for="order-status-filter" class="visually-hidden">Filtrer par statut</label>
      <select id="order-status-filter" name="statut" class="form-control-kibo">
        <option value="">Tous les statuts</option>
        <?php foreach (['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'] as $st): ?>
          <option value="<?= $st ?>" <?= $statut === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn-kibo btn-kibo-primary">Filtrer</button>
    </div>
  </form>

  <?php if (empty($commandes)): ?>
    <div class="kibo-card" role="status" style="text-align:center; color:var(--kibo-muted);">
      Aucune commande enregistrée. <a href="/commandes/create" class="alert-link">Créer une commande</a>.
    </div>
  <?php else: ?>
    <div class="kibo-card" style="overflow-x:auto; padding:0;">
      <table class="kibo-table">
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
            <td><a href="/commandes/<?= (int) $cmd['id'] ?>"><strong><?= e($cmd['numero_commande']) ?></strong></a></td>
            <td><?= e($cmd['client_nom']) ?> <?= e($cmd['client_prenom']) ?></td>
            <td><?= e($cmd['date_commande']) ?></td>
            <td><span class="role-pill"><?= e($cmd['statut']) ?></span></td>
            <td><?= (int) $cmd['nb_lignes'] ?></td>
            <td><strong><?= e(number_format((float) $cmd['total_ttc'], 0, ',', ' ')) ?> Ar</strong></td>
            <td><a class="btn-kibo btn-kibo-outline" href="/commandes/<?= (int) $cmd['id'] ?>">Détail</a></td>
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

<script src="/js/debounced-search.js" defer></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>