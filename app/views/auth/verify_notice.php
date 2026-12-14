<?php require __DIR__ . '/../layout/header.php'; ?>

<div style="max-width:520px; margin:2rem auto;">
  <div class="kibo-card" style="padding:1.5rem;">
    <h1 style="font-size:1.3rem; margin-bottom:0.4rem; color:var(--kibo-dark);">✉️ Vérification de votre adresse e-mail</h1>
    <p style="font-size:0.92rem; color:var(--kibo-muted); margin-bottom:1rem;">
      Pour passer ou valider des commandes sur la papeterie, votre adresse e-mail doit être confirmée.
      Consultez le lien de vérification généré (journal <code>storage/logs/mails.log</code> en mode démonstration).
    </p>

    <?php if (!empty($flash)): ?>
      <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
      <div role="<?= $isErr ? 'alert' : 'status' ?>" aria-live="<?= $isErr ? 'assertive' : 'polite' ?>" style="padding:0.75rem 1rem; border-radius:8px; margin-bottom:1rem; background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>; border:1px solid <?= $isErr ? '#fca5a5' : '#84e1bc' ?>;">
        <?= e($flash['message'] ?? '') ?>
      </div>
    <?php endif; ?>

    <form method="post" action="/verify-email/resend" data-disable-on-submit>
      <?php if (empty($user)): ?>
        <div style="margin-bottom:0.9rem;">
          <label for="email" style="display:block; font-weight:700; font-size:0.88rem; margin-bottom:0.3rem;">Votre adresse e-mail</label>
          <input id="email" name="email" type="email" class="form-control-kibo" autocomplete="email" required>
        </div>
      <?php else: ?>
        <p style="font-size:0.9rem; margin-bottom:1rem;">
          Adresse concernée : <strong><?= e(!empty($user['pending_email']) ? $user['pending_email'] : $user['email']) ?></strong>
        </p>
      <?php endif; ?>
      <button type="submit" class="btn-kibo btn-kibo-primary" style="width:100%; justify-content:center;">
        Renvoyer le lien de vérification
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>