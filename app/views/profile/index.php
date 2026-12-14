<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0;">Mon profil</h1>
    <small>Modifier vos informations et sécuriser votre compte.</small>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="kibo-card" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if (!empty($errors['_global'])): ?>
  <div class="kibo-card" role="alert"><?= e($errors['_global']) ?></div>
<?php endif; ?>

<section class="kibo-card">
  <h2>Vérification et changement d'adresse e-mail</h2>
  <?php $sessUser = AuthService::currentUser(); ?>
  <p style="margin-bottom:0.75rem;">
    Statut actuel :
    <?php if (!empty($sessUser['email_verified_at'])): ?>
      <strong style="color:var(--kibo-success);">✔ Adresse vérifiée</strong> (<?= e($sessUser['email_verified_at']) ?>)
    <?php else: ?>
      <strong style="color:var(--kibo-primary);">✖ Adresse non vérifiée</strong> — <a href="/verify-email/notice" style="text-decoration:underline;">Vérifier maintenant</a>
    <?php endif; ?>
  </p>
  <?php if (!empty($sessUser['pending_email'])): ?>
    <p style="background:#fef3c7; color:#92400e; padding:0.6rem 0.85rem; border-radius:6px; font-size:0.88rem; margin-bottom:0.85rem;">
      Nouvelle adresse en attente de confirmation : <strong><?= e($sessUser['pending_email']) ?></strong>. Votre adresse actuelle reste active jusqu'au clic sur le lien reçu.
    </p>
  <?php endif; ?>

  <form method="post" action="/profile/email" data-disable-on-submit style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:end;">
    <div style="flex:1; min-width:220px;">
      <label for="new_email" style="display:block; font-weight:700; font-size:0.85rem; margin-bottom:0.25rem;">Nouvelle adresse e-mail</label>
      <input id="new_email" name="email" type="email" class="form-control-kibo" required placeholder="nouvelle.adresse@papeterie.mg">
    </div>
    <button type="submit" class="btn-kibo btn-kibo-outline">Demander le changement d'e-mail</button>
  </form>
</section>

<section class="kibo-card">
  <h2>Changer le mot de passe</h2>
  <form method="post" action="/profile/password" data-disable-on-submit>
    <div class="form-group">
      <label for="current_password">Mot de passe actuel</label>
      <input id="current_password" name="current_password" type="password" class="form-control-kibo" required autocomplete="current-password">
      <?php if (!empty($errors['current_password'])): ?><small role="alert"><?= e($errors['current_password']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <label for="new_password">Nouveau mot de passe</label>
      <input id="new_password" name="new_password" type="password" class="form-control-kibo" required minlength="8" autocomplete="new-password">
      <?php if (!empty($errors['new_password'])): ?><small role="alert"><?= e($errors['new_password']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <label for="confirm_password">Confirmer le nouveau mot de passe</label>
      <input id="confirm_password" name="confirm_password" type="password" class="form-control-kibo" required minlength="8" autocomplete="new-password">
      <?php if (!empty($errors['confirm_password'])): ?><small role="alert"><?= e($errors['confirm_password']) ?></small><?php endif; ?>
    </div>
    <button type="submit" class="btn-kibo btn-kibo-primary">Changer le mot de passe</button>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
