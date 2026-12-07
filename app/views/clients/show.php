<?php function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Détail client #<?= (int)$client['id'] ?></title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Client : <?= e($client['nom']) ?> <?= e($client['prenom']) ?></h1>
    <div>
      <a href="/clients/<?= (int)$client['id'] ?>/edit" class="btn btn-warning">Modifier</a>
      <a href="/clients/<?= (int)$client['id'] ?>/delete" class="btn btn-danger">Supprimer</a>
      <a href="/clients" class="btn btn-secondary">Retour liste</a>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <p><strong>Type :</strong> <?= e($client['type_libelle']) ?></p>
      <p><strong>Téléphone :</strong> <?= e($client['telephone'] ?: 'Non renseigné') ?></p>
      <p><strong>Email :</strong> <?= e($client['email'] ?: 'Non renseigné') ?></p>
      <p class="mb-0"><strong>Adresse :</strong> <?= e($client['adresse'] ?: 'Non renseignée') ?></p>
    </div>
  </div>

  <h2 class="h5">Commandes associées (<?= count($orders) ?>)</h2>
  <?php if (empty($orders)): ?>
    <div class="alert alert-light border">Aucune commande enregistrée pour ce client.</div>
  <?php else: ?>
    <table class="table table-sm bg-white">
      <thead>
        <tr><th>N° Commande</th><th>Date</th><th>Statut</th><th>Total TTC</th></tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= e($o['numero_commande']) ?></td>
          <td><?= e($o['date_commande']) ?></td>
          <td><?= e($o['statut']) ?></td>
          <td><?= e(number_format((float)$o['total_ttc'], 0, ',', ' ')) ?> Ar</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
</body>
</html>