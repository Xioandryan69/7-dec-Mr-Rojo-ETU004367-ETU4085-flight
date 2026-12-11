<?php
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function err($errors, $k) { return $errors[$k] ?? ''; }

$isEdit = ($mode === 'edit');
$action = $isEdit ? '/clients/' . (int)$clientId : '/clients';

require __DIR__ . '/../layout/header.php';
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

<style>
  .client-form-wrapper {
    max-width: 680px;
    margin: 1.5rem auto;
  }

  .client-form-header {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 0.9rem;
    margin-bottom: 1.25rem;
  }

  .client-form-header h1 {
    font-size: 1.25rem;
    margin: 0 0 0.25rem 0;
    color: var(--kibo-dark);
  }

  .client-form-subtitle {
    margin: 0;
    font-size: 0.9rem;
    color: var(--kibo-muted);
  }

  .client-field {
    margin-bottom: 1rem;
  }

  .client-label {
    display: block;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 0.35rem;
    color: var(--kibo-dark);
  }

  .client-input {
    width: 100%;
    box-sizing: border-box;
  }

  .client-input.is-invalid {
    border-color: #dc2626;
  }

  .client-error {
    display: block;
    font-size: 0.82rem;
    color: #dc2626;
    margin-top: 0.25rem;
  }

  .client-form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e8f0;
    flex-wrap: wrap;
  }
</style>

<div class="client-form-wrapper">
  <div class="kibo-card" style="padding: 1.5rem;">
    <div class="client-form-header">
      <h1><?= $isEdit ? 'Modifier le client #' . (int)$clientId . ' ✏️' : 'Ajouter un client ➕' ?></h1>
      <p class="client-form-subtitle">
        <?= $isEdit ? 'Mettez à jour les informations de la fiche client.' : 'Renseignez les coordonnées du nouveau client.' ?>
      </p>
    </div>

    <form method="post" action="<?= e($action) ?>" novalidate>
      <div class="client-field">
        <label for="nom" class="client-label">Nom / Raison sociale *</label>
        <input
          id="nom"
          name="nom"
          class="form-control-kibo client-input <?= err($errors, 'nom') ? 'is-invalid' : '' ?>"
          value="<?= e($values['nom'] ?? '') ?>"
        >
        <?php if (err($errors, 'nom')): ?>
          <div class="client-error"><?= e(err($errors, 'nom')) ?></div>
        <?php endif; ?>
      </div>

      <div class="client-field">
        <label for="prenom" class="client-label">Prénom</label>
        <input
          id="prenom"
          name="prenom"
          class="form-control-kibo client-input <?= err($errors, 'prenom') ? 'is-invalid' : '' ?>"
          value="<?= e($values['prenom'] ?? '') ?>"
        >
        <?php if (err($errors, 'prenom')): ?>
          <div class="client-error"><?= e(err($errors, 'prenom')) ?></div>
        <?php endif; ?>
      </div>

      <div class="client-field">
        <label for="type_client_id" class="client-label">Type de client *</label>
        <select
          id="type_client_id"
          name="type_client_id"
          class="form-control-kibo client-input <?= err($errors, 'type_client_id') ? 'is-invalid' : '' ?>"
        >
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= ((int)($values['type_client_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
              <?= e($t['libelle']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (err($errors, 'type_client_id')): ?>
          <div class="client-error"><?= e(err($errors, 'type_client_id')) ?></div>
        <?php endif; ?>
      </div>

      <div class="client-field">
        <label for="telephone" class="client-label">Téléphone</label>
        <input
          id="telephone"
          name="telephone"
          class="form-control-kibo client-input <?= err($errors, 'telephone') ? 'is-invalid' : '' ?>"
          value="<?= e($values['telephone'] ?? '') ?>"
        >
        <?php if (err($errors, 'telephone')): ?>
          <div class="client-error"><?= e(err($errors, 'telephone')) ?></div>
        <?php endif; ?>
      </div>

      <div class="client-field">
        <label for="email" class="client-label">Email</label>
        <input
          id="email"
          name="email"
          type="email"
          class="form-control-kibo client-input <?= err($errors, 'email') ? 'is-invalid' : '' ?>"
          value="<?= e($values['email'] ?? '') ?>"
        >
        <?php if (err($errors, 'email')): ?>
          <div class="client-error"><?= e(err($errors, 'email')) ?></div>
        <?php endif; ?>
      </div>

      <div class="client-field">
        <label for="adresse" class="client-label">Adresse</label>
        <textarea
          id="adresse"
          name="adresse"
          rows="2"
          class="form-control-kibo client-input"
        ><?= e($values['adresse'] ?? '') ?></textarea>
      </div>

      <div class="client-form-actions">
        <a href="/clients" class="btn-kibo">Annuler</a>
        <button type="submit" class="btn-kibo btn-kibo-primary">
          <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?>
        </button>
      </div>
    </form>
  </div>
</div>
<<<<<<< HEAD
<script src="/js/form-submit.js" defer></script>
</body>
</html>
=======

<?php require __DIR__ . '/../layout/footer.php'; ?>
>>>>>>> bc1fb08f6a9d399870a5341fadbd540907e5bc00
