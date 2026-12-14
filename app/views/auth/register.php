<?php
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
function cls_invalid($errors, $field) {
    return ($errors[$field] ?? '') !== '' ? 'is-invalid' : '';
}
require __DIR__ . '/../layout/header.php';
?>

<style>
  .auth-wrapper {
    max-width: 560px;
    margin: 1.5rem auto;
  }

  .auth-header {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 0.9rem;
    margin-bottom: 1.25rem;
  }

  .auth-header h1 {
    font-size: 1.25rem;
    margin: 0 0 0.25rem 0;
    color: var(--kibo-dark);
  }

  .auth-subtitle {
    margin: 0;
    font-size: 0.9rem;
    color: var(--kibo-muted);
  }

  .auth-field {
    margin-bottom: 1rem;
  }

  .auth-label {
    display: block;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 0.35rem;
    color: var(--kibo-dark);
  }

  .auth-input {
    width: 100%;
    box-sizing: border-box;
  }

  .auth-input.is-invalid {
    border-color: #dc2626;
  }

  .auth-input.is-valid {
    border-color: #2a9d8f;
  }

  .auth-error {
    display: block;
    font-size: 0.82rem;
    color: #dc2626;
    margin-top: 0.25rem;
  }

  .auth-error:empty {
    display: none;
  }

  .d-none {
    display: none !important;
  }

  .alert {
    padding: 0.75rem 1rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
    border: 1px solid transparent;
  }

  .alert-success {
    background-color: #dcfce7;
    border-color: #86efac;
    color: #166534;
  }

  .alert-danger {
    background-color: #fee2e2;
    border-color: #fca5a5;
    color: #991b1b;
  }

  .auth-footer {
    margin-top: 1.25rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e8f0;
    text-align: center;
    font-size: 0.9rem;
    color: var(--kibo-muted);
  }
</style>

<div class="auth-wrapper">
  <div class="kibo-card" style="padding: 1.5rem;">
    <div class="auth-header">
      <h1>Inscription utilisateur 📝</h1>
      <p class="auth-subtitle">Créez votre compte pour commander vos fournitures et articles de papeterie.</p>
    </div>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success">Inscription réussie ✅</div>
    <?php endif; ?>

    <form id="registerForm" method="post" action="/register" novalidate data-disable-on-submit>
      <div id="formStatus" class="alert d-none" role="status" aria-live="polite"></div>

      <div class="auth-field">
        <label for="nom" class="auth-label">Nom</label>
        <input id="nom" name="nom" class="form-control-kibo auth-input <?= cls_invalid($errors, 'nom') ?>" value="<?= e($values['nom'] ?? '') ?>" aria-describedby="nomError" <?= cls_invalid($errors, 'nom') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="nomError"><?= e($errors['nom'] ?? '') ?></div>
      </div>

      <div class="auth-field">
        <label for="prenom" class="auth-label">Prénom</label>
        <input id="prenom" name="prenom" class="form-control-kibo auth-input <?= cls_invalid($errors, 'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>" aria-describedby="prenomError" <?= cls_invalid($errors, 'prenom') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="prenomError"><?= e($errors['prenom'] ?? '') ?></div>
      </div>

      <div class="auth-field">
        <label for="email" class="auth-label">Email</label>
        <input id="email" name="email" type="email" class="form-control-kibo auth-input <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>" aria-describedby="emailError" <?= cls_invalid($errors, 'email') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="emailError"><?= e($errors['email'] ?? '') ?></div>
      </div>

      <div class="auth-field">
        <label for="password" class="auth-label">Mot de passe</label>
        <input id="password" name="password" type="password" class="form-control-kibo auth-input <?= cls_invalid($errors, 'password') ?>" aria-describedby="passwordError" <?= cls_invalid($errors, 'password') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
      </div>

      <div class="auth-field">
        <label for="confirm_password" class="auth-label">Confirmation</label>
        <input id="confirm_password" name="confirm_password" type="password" class="form-control-kibo auth-input <?= cls_invalid($errors, 'confirm_password') ?>" aria-describedby="confirmPasswordError" <?= cls_invalid($errors, 'confirm_password') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></div>
      </div>

      <div class="auth-field">
        <label for="telephone" class="auth-label">Téléphone</label>
        <input id="telephone" name="telephone" class="form-control-kibo auth-input <?= cls_invalid($errors, 'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>" aria-describedby="telephoneError" <?= cls_invalid($errors, 'telephone') ? 'aria-invalid="true"' : '' ?> required>
        <div class="invalid-feedback auth-error" id="telephoneError"><?= e($errors['telephone'] ?? '') ?></div>
      </div>

      <button class="btn-kibo btn-kibo-primary" type="submit" style="width: 100%; justify-content: center;">
        S'inscrire
      </button>
    </form>

    <div class="auth-footer">
      Déjà inscrit ? <a href="/login">Se connecter</a>
    </div>
  </div>
</div>

<script src="/js/validation-ajax.js" defer></script>

<?php require __DIR__ . '/../layout/footer.php'; ?>