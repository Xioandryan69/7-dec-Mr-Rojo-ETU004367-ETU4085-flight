<?php function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Nouvelle commande — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-sm">
        <div class="card-header"><h1 class="h4 mb-0">Saisir une commande</h1></div>
        <div class="card-body">
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="/commandes" data-disable-on-submit>
            <div class="mb-3">
              <label for="client_id" class="form-label">Client *</label>
              <select id="client_id" name="client_id" class="form-select" required>
                <option value="">-- Choisir un client --</option>
                <?php foreach ($clients as $c): ?>
                  <option value="<?= (int)$c['id'] ?>">
                    <?= e($c['nom']) ?> <?= e($c['prenom']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <h2 class="h6 mt-4">Lignes de commande</h2>
            <?php for ($i = 0; $i < 3; $i++): ?>
              <div class="row g-2 mb-2">
                <div class="col-md-8">
                  <select name="produit_id[]" class="form-select">
                    <option value="">-- Produit (ligne <?= $i + 1 ?>) --</option>
                    <?php foreach ($produits as $p): ?>
                      <option value="<?= (int)$p['id'] ?>">
                        [<?= e($p['reference']) ?>] <?= e($p['libelle']) ?> — <?= e(number_format((float)$p['prix_unitaire'], 0, ',', ' ')) ?> Ar (stock: <?= (int)$p['stock'] ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <input type="number" name="quantite[]" class="form-control" min="1" placeholder="Quantité">
                </div>
              </div>
            <?php endfor; ?>

            <div class="d-flex justify-content-between mt-4">
              <a href="/commandes" class="btn btn-secondary">Annuler</a>
              <button type="submit" class="btn btn-success">Valider la commande</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/js/form-submit.js" defer></script>
</body>
</html>