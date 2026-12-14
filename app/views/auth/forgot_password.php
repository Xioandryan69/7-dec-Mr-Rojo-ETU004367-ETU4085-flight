<?php require __DIR__ . '/../layout/header.php'; ?>

<div style="max-width:460px; margin:2rem auto;">
  <div class="kibo-card" style="padding:1.5rem;">
    <h1 style="font-size:1.3rem; margin-bottom:0.35rem; color:var(--kibo-dark);">🔑 Mot de passe oublié</h1>
    <p style="font-size:0.9rem; color:var(--kibo-muted); margin-bottom:1.25rem;">
      Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation valable 1 heure.
    </p>

    <?php if (!empty($flash)): ?>
      <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
      <div role="<?= $isErr ? 'alert' : 'status' ?>" aria-live="<?= $isErr ? 'assertive' : 'polite' ?>" style="padding:0.75rem 1rem; border-radius:8px; margin-bottom:1rem; background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>; border:1px solid <?= $isErr ? '#fca5a5' : '#84e1bc' ?>;">
        <?= e($flash['message'] ?? '') ?>
      </div>
    <?php endif; ?>

    <form method="post" action="/forgot-password" data-disable-on-submit>
      <div style="margin-bottom:1rem;">
        <label for="email" style="display:block; font-weight:700; font-size:0.9rem; margin-bottom:0.35rem;">Adresse e-mail *</label>
        <input id="email" name="email" type="email" class="form-control-kibo" autocomplete="email" required placeholder="exemple@papeterie.mg">
      </div>
      <button type="submit" class="btn-kibo btn-kibo-primary" style="width:100%; justify-content:center;">
        Envoyer le lien de réinitialisation
      </button>
    </form>

    <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--kibo-border); text-align:center; font-size:0.9rem;">
      <a href="/login" style="color:var(--kibo-primary); font-weight:600;">← Retour à la connexion</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>