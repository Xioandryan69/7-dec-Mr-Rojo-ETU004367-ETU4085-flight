<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

require __DIR__ . '/../layout/header.php';
?>

<style>
  .detail-actions {
    display: flex;
    gap: 0.45rem;
    flex-wrap: wrap;
  }

  .btn-kibo-danger {
    border-color: #dc2626;
    color: #dc2626;
    background-color: #ffffff;
  }

  .btn-kibo-danger:hover {
    background-color: #fef2f2;
  }

  .client-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
  }

  .client-info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
  }

  .client-info-label {
    font-size: 0.82rem;
    color: var(--kibo-muted);
    font-weight: 500;
  }

  .client-info-value {
    font-size: 0.95rem;
    color: var(--kibo-dark);
  }

  .orders-section {
    margin-top: 1.5rem;
  }

  .orders-title {
    font-size: 1.05rem;
    margin: 0 0 0.85rem 0;
    color: var(--kibo-dark);
  }

  .orders-table-wrap {
    overflow-x: auto;
  }

  .orders-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
  }

  .orders-table th,
  .orders-table td {
    padding: 0.7rem 0.85rem;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
  }

  .orders-table th {
    background-color: #f8fafc;
    color: var(--kibo-dark);
    font-weight: 600;
  }

  .orders-table tbody tr:hover {
    background-color: #f8fafc;
  }

  .order-status-badge {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.78rem;
    background-color: #f1f5f9;
    color: var(--kibo-dark);
    border: 1px solid #cbd5e1;
  }

  .orders-empty {
    text-align: center;
    padding: 1.5rem;
    color: var(--kibo-muted);
    font-size: 0.92rem;
  }
</style>
<nav aria-label="Fil d'Ariane" style="margin-bottom:0.85rem; font-size:0.88rem; color:var(--kibo-muted);">
  <a href="/">Accueil</a> &rsaquo;
  <a href="/clients">Clients</a> &rsaquo;
  <span><?= e($client['nom']) ?> <?= e($client['prenom']) ?></span>
</nav>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.25rem; margin:0; color:var(--kibo-dark);">
      Client : <?= e($client['nom']) ?> <?= e($client['prenom']) ?> 👤
    </h1>
    <small style="color:var(--kibo-muted);">Fiche client #<?= (int)$client['id'] ?> et historique des commandes.</small>
  </div>

  <div class="detail-actions">
    <a href="/clients/<?= (int)$client['id'] ?>/edit" class="btn-kibo">Modifier</a>
    <a href="/clients/<?= (int)$client['id'] ?>/delete" class="btn-kibo btn-kibo-danger">Supprimer</a>
    <a href="/clients" class="btn-kibo btn-kibo-primary">Retour liste</a>
  </div>
</div>

<div class="kibo-card" style="padding: 1.35rem;">
  <div class="client-info-grid">
    <div class="client-info-item">
      <span class="client-info-label">Type</span>
      <span class="client-info-value"><?= e($client['type_libelle']) ?></span>
    </div>

    <div class="client-info-item">
      <span class="client-info-label">Téléphone</span>
      <span class="client-info-value"><?= e($client['telephone'] ?: 'Non renseigné') ?></span>
    </div>

    <div class="client-info-item">
      <span class="client-info-label">Email</span>
      <span class="client-info-value"><?= e($client['email'] ?: 'Non renseigné') ?></span>
    </div>

    <div class="client-info-item">
      <span class="client-info-label">Adresse</span>
      <span class="client-info-value"><?= e($client['adresse'] ?: 'Non renseignée') ?></span>
    </div>
  </div>
</div>

<section class="orders-section">
  <h2 class="orders-title">Commandes associées (<?= count($orders) ?>) 📦</h2>

  <?php if (empty($orders)): ?>
    <div class="kibo-card orders-empty">
      Aucune commande enregistrée pour ce client.
    </div>
  <?php else: ?>
    <div class="kibo-card orders-table-wrap" style="padding: 0;">
      <table class="orders-table">
        <thead>
          <tr>
            <th>N° Commande</th>
            <th>Date</th>
            <th>Statut</th>
            <th>Total TTC</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['numero_commande']) ?></strong></td>
            <td><?= e($o['date_commande']) ?></td>
            <td><span class="order-status-badge"><?= e($o['statut']) ?></span></td>
            <td><?= e(number_format((float)$o['total_ttc'], 0, ',', ' ')) ?> Ar</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>