<?php
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}
require __DIR__ . '/../layout/header.php';
?>

<style>
  .auth-wrapper {
    max-width: 440px;
    margin: 2rem auto;
  }

  .auth-header {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 0.9rem;
    margin-bottom: 1.25rem;
    text-align: center;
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

  .auth-alert {
    padding: 0.75rem 1rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
    border: 1px solid #fecaca;
    background-color: #fef2f2;
    color: #991b1b;
  }

  .auth-alert-success {
    border-color: #86efac;
    background-color: #dcfce7;
    color: #166534;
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
      <h1>Connexion 🔐</h1>
      <p class="auth-subtitle">Accédez à votre espace Papeterie.</p>
    </div>

    <?php if (!empty($flash)): ?>
      <?php $isSuccess = (($flash['type'] ?? '') === 'success'); ?>
      <div class="auth-alert <?= $isSuccess ? 'auth-alert-success' : '' ?>" role="status" aria-live="polite">
        <?= e($flash['message'] ?? '') ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div class="auth-alert" role="alert" aria-live="assertive">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="/login" data-disable-on-submit>
      <div class="auth-field">
        <label for="email" class="auth-label">Adresse e-mail</label>
        <input id="email" name="email" type="email" class="form-control-kibo auth-input" autocomplete="username" required>
      </div>

      <div class="auth-field">
        <label for="password" class="auth-label">Mot de passe</label>
        <input id="password" name="password" type="password" class="form-control-kibo auth-input" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn-kibo btn-kibo-primary" style="width: 100%; justify-content: center;">
        Se connecter
      </button>
    </form>

<div class="auth-footer">
      <a href="/register">Créer un compte</a> · <a href="/forgot-password">Mot de passe oublié ?</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>