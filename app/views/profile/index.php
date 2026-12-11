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
  <h2>Informations personnelles</h2>
  <form method="post" action="/profile" data-disable-on-submit>
    <div class="form-group">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" class="form-control-kibo" value="<?= e($values['nom'] ?? '') ?>" required minlength="2">
      <?php if (!empty($errors['nom'])): ?><small role="alert"><?= e($errors['nom']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <label for="prenom">Prénom</label>
      <input id="prenom" name="prenom" class="form-control-kibo" value="<?= e($values['prenom'] ?? '') ?>" required minlength="2">
      <?php if (!empty($errors['prenom'])): ?><small role="alert"><?= e($errors['prenom']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" class="form-control-kibo" value="<?= e($values['email'] ?? '') ?>" required>
      <?php if (!empty($errors['email'])): ?><small role="alert"><?= e($errors['email']) ?></small><?php endif; ?>
    </div>
    <button type="submit" class="btn-kibo btn-kibo-primary">Enregistrer le profil</button>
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
