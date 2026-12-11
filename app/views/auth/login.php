<?php function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion — Papeterie</title>
  <style>
    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: #fee2e2;
      color: #1f2937;
      font-family: sans-serif;
      padding: 16px;
    }

    .login-box {
      width: 100%;
      max-width: 380px;
      border: 1px solid #dc2626;
      background-color: #ffffff;
    }

    .login-header {
      padding: 14px 18px;
      border-bottom: 1px solid #dc2626;
      background-color: #fecaca;
      text-align: center;
    }

    .login-header h1 {
      margin: 0;
      font-size: 1.2rem;
      font-weight: normal;
      color: #7f1d1d;
    }

    .login-body { padding: 18px; }

    .message-box {
      border: 1px solid #dc2626;
      background-color: #fef2f2;
      padding: 10px 12px;
      margin-bottom: 14px;
      font-size: 0.9rem;
    }

    .field { margin-bottom: 14px; }

    .field label {
      display: block;
      margin-bottom: 6px;
      font-size: 0.9rem;
    }

    .field input {
      width: 100%;
      padding: 8px 10px;
      border: 1px solid #fca5a5;
      background-color: #ffffff;
      font-size: 0.95rem;
    }

    .field input:focus {
      outline: none;
      border-color: #dc2626;
      background-color: #fef2f2;
    }

    .btn-submit {
      width: 100%;
      padding: 9px 12px;
      border: 1px solid #dc2626;
      background-color: #fecaca;
      color: #7f1d1d;
      font-size: 0.95rem;
      cursor: pointer;
    }

    .btn-submit:hover { background-color: #fca5a5; }

    .divider {
      border: 0;
      border-top: 1px solid #fecaca;
      margin: 16px 0;
    }

    .footer-link {
      text-align: center;
      font-size: 0.9rem;
    }

    .footer-link a { color: #b91c1c; }
  </style>
</head>
<body>
  <main class="login-box">
    <div class="login-header"><h1>Connexion</h1></div>
    <div class="login-body">
      <?php if (!empty($flash)): ?>
        <div class="message-box"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="message-box"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="/login" novalidate>
        <div class="field">
          <label for="email">Adresse e-mail</label>
          <input id="email" name="email" type="email" value="<?= e('admin@papeterie.mg') ?>" required>
        </div>
        <div class="field">
          <label for="password">Mot de passe</label>
          <input id="password" name="password" type="password" value="password" required>
        </div>
        <button type="submit" class="btn-submit">Se connecter</button>
      </form>

      <hr class="divider">
      <div class="footer-link"><a href="/register">Créer un compte</a></div>
    </div>
  </main>
</body>
</html>