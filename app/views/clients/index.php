<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function pageUrl($p, $search, $typeId) {
    $qs = http_build_query(array_filter(['page' => $p, 'q' => $search, 'type_id' => $typeId], fn($x) => $x !== null && $x !== ''));
    return '/clients' . ($qs ? '?' . $qs : '');
}

require __DIR__ . '/../layout/header.php';
?>

<style>
  .clients-filter-form {
    display: grid;
    grid-template-columns: 2fr 1.5fr auto;
    gap: 0.6rem;
    margin-bottom: 1.25rem;
    align-items: center;
  }

  @media (max-width: 768px) {
    .clients-filter-form {
      grid-template-columns: 1fr;
    }
  }

  .clients-table-wrap {
    overflow-x: auto;
  }

  .clients-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.92rem;
  }

  .clients-table th,
  .clients-table td {
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
  }

  .clients-table th {
    background-color: #f8fafc;
    color: var(--kibo-dark);
    font-weight: 600;
  }

  .clients-table tbody tr:hover {
    background-color: #f8fafc;
  }

  .client-badge {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.78rem;
    background-color: #f1f5f9;
    color: var(--kibo-dark);
    border: 1px solid #cbd5e1;
  }

  .client-actions {
    display: flex;
    gap: 0.35rem;
    justify-content: flex-end;
    flex-wrap: wrap;
  }

  .btn-kibo-sm {
    padding: 0.32rem 0.6rem;
    font-size: 0.82rem;
  }

  .btn-kibo-danger {
    border-color: #dc2626;
    color: #dc2626;
    background-color: #ffffff;
  }

  .btn-kibo-danger:hover {
    background-color: #fef2f2;
  }

  .kibo-alert {
    padding: 0.75rem 1rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
    border: 1px solid #cbd5e1;
    background-color: #f8fafc;
    color: var(--kibo-dark);
  }

  .kibo-alert-success {
    border-color: #86efac;
    background-color: #dcfce7;
    color: #166534;
  }

  .kibo-alert-danger {
    border-color: #fca5a5;
    background-color: #fee2e2;
    color: #991b1b;
  }

  .kibo-pagination {
    display: flex;
    justify-content: center;
    gap: 0.35rem;
    margin-top: 1.25rem;
    flex-wrap: wrap;
  }

  .page-link-kibo {
    display: inline-block;
    padding: 0.4rem 0.75rem;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background-color: #ffffff;
    color: var(--kibo-dark);
    text-decoration: none;
    font-size: 0.88rem;
  }

  .page-link-kibo.active {
    font-weight: 600;
    border-color: var(--kibo-dark);
    background-color: #f1f5f9;
  }

  .page-link-kibo.disabled {
    opacity: 0.45;
    pointer-events: none;
  }
</style>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.25rem; margin:0; color:var(--kibo-dark);">
      Clients de la papeterie (<?= (int)$total ?>) 👥
    </h1>
    <small style="color:var(--kibo-muted);">Recherchez, filtrez et gérez vos fiches clients.</small>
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
