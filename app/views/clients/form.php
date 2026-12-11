<?php
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
function err($errors, $k) { return $errors[$k] ?? ''; }

$isEdit = ($mode === 'edit');
$action = $isEdit ? '/clients/' . (int)$clientId : '/clients';

require __DIR__ . '/../layout/header.php';
?>

<nav aria-label="Fil d'Ariane" style="margin-bottom:0.85rem; font-size:0.88rem; color:var(--kibo-muted);">
  <a href="/">Accueil</a> &rsaquo;
  <a href="/clients">Clients</a> &rsaquo;
  <span><?= $isEdit ? 'Modifier client #' . (int)$clientId : 'Nouveau client' ?></span>
</nav>

<div class="client-form-wrapper">
  <div class="kibo-card" style="padding: 1.5rem;">
    <div class="client-form-header">
      <h1><?= $isEdit ? 'Modifier le client #' . (int)$clientId . ' ✏️' : 'Ajouter un client ➕' ?></h1>
      <p class="client-form-subtitle">
        <?= $isEdit ? 'Mettez à jour les informations de la fiche client.' : 'Renseignez les coordonnées du nouveau client.' ?>
      </p>
    </div>

    <form method="post" action="<?= e($action) ?>" novalidate data-disable-on-submit>
      <div class="client-field">
        <label for="nom" class="client-label">Nom / Raison sociale *</label>
        <input id="nom" name="nom" class="form-control-kibo client-input <?= err($errors, 'nom') ? 'is-invalid' : '' ?>" value="<?= e($values['nom'] ?? '') ?>">
        <?php if (err($errors, 'nom')): ?><div class="client-error"><?= e(err($errors, 'nom')) ?></div><?php endif; ?>
      </div>

      <div class="client-field">
        <label for="prenom" class="client-label">Prénom</label>
        <input id="prenom" name="prenom" class="form-control-kibo client-input <?= err($errors, 'prenom') ? 'is-invalid' : '' ?>" value="<?= e($values['prenom'] ?? '') ?>">
        <?php if (err($errors, 'prenom')): ?><div class="client-error"><?= e(err($errors, 'prenom')) ?></div><?php endif; ?>
      </div>

      <div class="client-field">
        <label for="type_client_id" class="client-label">Type de client *</label>
        <select id="type_client_id" name="type_client_id" class="form-control-kibo client-input <?= err($errors, 'type_client_id') ? 'is-invalid' : '' ?>">
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= ((int)($values['type_client_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
              <?= e($t['libelle']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (err($errors, 'type_client_id')): ?><div class="client-error"><?= e(err($errors, 'type_client_id')) ?></div><?php endif; ?>
      </div>

      <div class="client-field">
        <label for="telephone" class="client-label">Téléphone</label>
        <input id="telephone" name="telephone" class="form-control-kibo client-input <?= err($errors, 'telephone') ? 'is-invalid' : '' ?>" value="<?= e($values['telephone'] ?? '') ?>">
        <?php if (err($errors, 'telephone')): ?><div class="client-error"><?= e(err($errors, 'telephone')) ?></div><?php endif; ?>
      </div>

      <div class="client-field">
        <label for="email" class="client-label">Email</label>
        <input id="email" name="email" type="email" class="form-control-kibo client-input <?= err($errors, 'email') ? 'is-invalid' : '' ?>" value="<?= e($values['email'] ?? '') ?>">
        <?php if (err($errors, 'email')): ?><div class="client-error"><?= e(err($errors, 'email')) ?></div><?php endif; ?>
      </div>

      <div class="client-field">
        <label for="adresse" class="client-label">Adresse</label>
        <textarea id="adresse" name="adresse" rows="2" class="form-control-kibo client-input"><?= e($values['adresse'] ?? '') ?></textarea>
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

<?php require __DIR__ . '/../layout/footer.php'; ?>