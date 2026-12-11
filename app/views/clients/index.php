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

  <div>
    <a href="/clients/create" class="btn-kibo btn-kibo-primary">+ Nouveau client</a>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <?php $type = $flash['type'] ?? ''; ?>
  <div class="kibo-alert <?= $type === 'success' ? 'kibo-alert-success' : ($type === 'danger' ? 'kibo-alert-danger' : '') ?>">
    <?= e($flash['message'] ?? '') ?>
  </div>
<?php endif; ?>

<form method="get" action="/clients" class="clients-filter-form">
  <input
    type="text"
    name="q"
    class="form-control-kibo"
    placeholder="Rechercher par nom, prénom, email ou téléphone..."
    value="<?= e($search) ?>"
  >

  <select name="type_id" class="form-control-kibo">
    <option value="">Tous les types de clients</option>
    <?php foreach ($types as $t): ?>
      <option value="<?= (int)$t['id'] ?>" <?= ((int)$typeId === (int)$t['id']) ? 'selected' : '' ?>>
        <?= e($t['libelle']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <button type="submit" class="btn-kibo">Filtrer</button>
</form>

<?php if (empty($clients)): ?>
  <div class="kibo-card" style="text-align:center; padding:2.5rem;">
    <p style="font-size:1.05rem; margin-bottom:1rem; color:var(--kibo-dark);">Aucun client trouvé.</p>
    <a href="/clients" class="btn-kibo">Réinitialiser les filtres</a>
    <a href="/clients/create" class="btn-kibo btn-kibo-primary">+ Ajouter un client</a>
  </div>
<?php else: ?>
  <div class="kibo-card clients-table-wrap" style="padding:0;">
    <table class="clients-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Nom / Prénom</th>
          <th>Type</th>
          <th>Téléphone</th>
          <th>Email</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($clients as $c): ?>
        <tr>
          <td><?= (int)$c['id'] ?></td>
          <td><strong><?= e($c['nom']) ?></strong> <?= e($c['prenom']) ?></td>
          <td><span class="client-badge"><?= e($c['type_libelle']) ?></span></td>
          <td><?= e($c['telephone'] ?: '—') ?></td>
          <td><?= e($c['email'] ?: '—') ?></td>
          <td>
            <div class="client-actions">
              <a href="/clients/<?= (int)$c['id'] ?>" class="btn-kibo btn-kibo-sm">Détail</a>
              <a href="/clients/<?= (int)$c['id'] ?>/edit" class="btn-kibo btn-kibo-sm">Modifier</a>
              <a href="/clients/<?= (int)$c['id'] ?>/delete" class="btn-kibo btn-kibo-sm btn-kibo-danger">Supprimer</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="kibo-pagination" aria-label="Pagination clients">
      <a class="page-link-kibo <?= $page <= 1 ? 'disabled' : '' ?>"
         href="<?= e(pageUrl(max(1, $page - 1), $search, $typeId)) ?>">Précédent</a>

      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a class="page-link-kibo <?= $p === $page ? 'active' : '' ?>"
           href="<?= e(pageUrl($p, $search, $typeId)) ?>"><?= $p ?></a>
      <?php endfor; ?>

      <a class="page-link-kibo <?= $page >= $totalPages ? 'disabled' : '' ?>"
         href="<?= e(pageUrl(min($totalPages, $page + 1), $search, $typeId)) ?>">Suivant</a>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>