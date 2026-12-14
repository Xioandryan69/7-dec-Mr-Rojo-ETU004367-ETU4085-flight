<?php require __DIR__ . '/../layout/header.php'; ?>

<div style="max-width:460px; margin:2rem auto;">
  <div class="kibo-card" style="padding:1.5rem;">
    <h1 style="font-size:1.3rem; margin-bottom:0.35rem; color:var(--kibo-dark);">🔒 Nouveau mot de passe</h1>
    <p style="font-size:0.9rem; color:var(--kibo-muted); margin-bottom:1.25rem;">
      Choisissez un nouveau mot de passe sécurisé (8 caractères minimum).
    </p>

    <?php if (!empty($flash)): ?>
      <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
      <div role="<?= $isErr ? 'alert' : 'status' ?>" aria-live="<?= $isErr ? 'assertive' : 'polite' ?>" style="padding:0.75rem 1rem; border-radius:8px; margin-bottom:1rem; background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>; border:1px solid <?= $isErr ? '#fca5a5' : '#84e1bc' ?>;">
        <?= e($flash['message'] ?? '') ?>
      </div>
    <?php endif; ?>

    <form id="resetPasswordForm" method="post" action="/reset-password" data-disable-on-submit>
      <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

      <div style="margin-bottom:1rem;">
        <label for="password" style="display:block; font-weight:700; font-size:0.9rem; margin-bottom:0.35rem;">Nouveau mot de passe *</label>
        <input id="password" name="password" type="password" class="form-control-kibo" autocomplete="new-password" required minlength="8">
      </div>

      <div style="margin-bottom:1.15rem;">
        <label for="password_confirm" style="display:block; font-weight:700; font-size:0.9rem; margin-bottom:0.35rem;">Confirmer le mot de passe *</label>
        <input id="password_confirm" name="password_confirm" type="password" class="form-control-kibo" autocomplete="new-password" required minlength="8">
      </div>

      <button type="submit" class="btn-kibo btn-kibo-primary" style="width:100%; justify-content:center;">
        Enregistrer le nouveau mot de passe
      </button>
    </form>
  </div>
</div>

<script>
const resetForm = document.getElementById("resetPasswordForm");
const newPassword = document.getElementById("password");
const passwordConfirmation = document.getElementById("password_confirm");

function validatePasswordConfirmation() {
  const mismatch = passwordConfirmation.value !== "" && passwordConfirmation.value !== newPassword.value;
  passwordConfirmation.setCustomValidity(mismatch ? "Les mots de passe ne correspondent pas." : "");
  return !mismatch;
}

newPassword.addEventListener("input", validatePasswordConfirmation);
passwordConfirmation.addEventListener("input", validatePasswordConfirmation);
resetForm.addEventListener("submit", (event) => {
  if (!validatePasswordConfirmation()) {
    event.preventDefault();
    passwordConfirmation.reportValidity();
  }
});
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>