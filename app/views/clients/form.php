<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function err($errors, $k) { return $errors[$k] ?? ''; }
$isEdit = ($mode === 'edit');
$action = $isEdit ? '/clients/' . (int)$clientId : '/clients';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title><?= $isEdit ? 'Modifier un client' : 'Nouveau client' ?></title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-md-7">
      <div class="card">
        <div class="card-header">
          <h1 class="h4 mb-0"><?= $isEdit ? 'Modifier le client #' . (int)$clientId : 'Ajouter un client' ?></h1>
        </div>
        <div class="card-body">
          <form method="post" action="<?= e($action) ?>" novalidate data-disable-on-submit>
            <div class="mb-3">
              <label for="nom" class="form-label">Nom / Raison sociale *</label>
              <input id="nom" name="nom" class="form-control <?= err($errors, 'nom') ? 'is-invalid' : '' ?>" value="<?= e($values['nom']) ?>">
              <div class="invalid-feedback"><?= e(err($errors, 'nom')) ?></div>
            </div>

            <div class="mb-3">
              <label for="prenom" class="form-label">Prénom</label>
              <input id="prenom" name="prenom" class="form-control <?= err($errors, 'prenom') ? 'is-invalid' : '' ?>" value="<?= e($values['prenom']) ?>">
              <div class="invalid-feedback"><?= e(err($errors, 'prenom')) ?></div>
            </div>

            <div class="mb-3">
              <label for="type_client_id" class="form-label">Type de client *</label>
              <select id="type_client_id" name="type_client_id" class="form-select <?= err($errors, 'type_client_id') ? 'is-invalid' : '' ?>">
                <?php foreach ($types as $t): ?>
                  <option value="<?= (int)$t['id'] ?>" <?= ((int)$values['type_client_id'] === (int)$t['id']) ? 'selected' : '' ?>>
                    <?= e($t['libelle']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback"><?= e(err($errors, 'type_client_id')) ?></div>
            </div>

            <div class="mb-3">
              <label for="telephone" class="form-label">Téléphone</label>
              <input id="telephone" name="telephone" class="form-control <?= err($errors, 'telephone') ? 'is-invalid' : '' ?>" value="<?= e($values['telephone']) ?>">
              <div class="invalid-feedback"><?= e(err($errors, 'telephone')) ?></div>
            </div>

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input id="email" name="email" type="email" class="form-control <?= err($errors, 'email') ? 'is-invalid' : '' ?>" value="<?= e($values['email']) ?>">
              <div class="invalid-feedback"><?= e(err($errors, 'email')) ?></div>
            </div>

            <div class="mb-3">
              <label for="adresse" class="form-label">Adresse</label>
              <textarea id="adresse" name="adresse" rows="2" class="form-control"><?= e($values['adresse']) ?></textarea>
            </div>

            <div class="d-flex justify-content-between">
              <a href="/clients" class="btn btn-secondary">Annuler</a>
              <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?></button>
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