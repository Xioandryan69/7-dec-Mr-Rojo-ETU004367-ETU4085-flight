<?php function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Confirmer la suppression</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card border-danger">
        <div class="card-header bg-danger text-white">Confirmation de suppression</div>
        <div class="card-body">
          <p>Voulez-vous vraiment supprimer le client <strong><?= e($client['nom']) ?> <?= e($client['prenom']) ?></strong> ?</p>
          <form method="post" action="/clients/<?= (int)$client['id'] ?>/delete" class="d-flex justify-content-end gap-2" data-disable-on-submit>
            <a href="/clients/<?= (int)$client['id'] ?>" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/js/form-submit.js" defer></script>
</body>
</html>