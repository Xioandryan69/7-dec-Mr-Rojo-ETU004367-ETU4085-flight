<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
$maxMontant = 1;
foreach ($parTypeClient as $row) {
    if ((float)$row['montant'] > $maxMontant) {
        $maxMontant = (float)$row['montant'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Tableau de bord — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-0">Tableau de bord — Papeterie</h1>
      <small class="text-muted">Connecté : <?= e(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?> (<?= e($user['role_libelle'] ?? '') ?>)</small>
    </div>
    <div class="d-flex gap-2">
      <a href="/clients" class="btn btn-outline-primary">Clients</a>
      <a href="/produits" class="btn btn-outline-secondary">Produits</a>
      <a href="/logout" class="btn btn-outline-danger">Déconnexion</a>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Clients actifs</div>
        <div class="h3 mb-0"><?= $nbClients ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Articles en catalogue</div>
        <div class="h3 mb-0"><?= $nbProduits ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Commandes valides</div>
        <div class="h3 mb-0"><?= $nbCommandes ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Chiffre d'affaires</div>
        <div class="h3 mb-0"><?= e(number_format($caTotal, 0, ',', ' ')) ?> Ar</div>
      </div></div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header">Montant des commandes par type de client</div>
    <div class="card-body">
      <?php foreach ($parTypeClient as $item): ?>
        <?php $pct = round(((float)$item['montant'] / $maxMontant) * 100); ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <strong><?= e($item['libelle']) ?></strong>
            <span><?= e(number_format((float)$item['montant'], 0, ',', ' ')) ?> Ar</span>
          </div>
          <div class="progress" style="height: 20px;">
            <div class="progress-bar bg-primary" style="width: <?= $pct ?>%;"><?= $pct ?>%</div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
</body>
</html>