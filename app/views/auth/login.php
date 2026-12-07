<?php function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion — Papeterie</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-header text-center"><h1 class="h4 mb-0">Connexion</h1></div>
        <div class="card-body">
          <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>

          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post" action="/login" novalidate>
            <div class="mb-3">
              <label for="email" class="form-label">Adresse e-mail</label>
              <input id="email" name="email" type="email" class="form-control" value="<?= e('admin@papeterie.mg') ?>" required>
            </div>
            <div class="mb-3">
              <label for="password" class="form-label">Mot de passe</label>
              <input id="password" name="password" type="password" class="form-control"  value="password"required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Se connecter</button>
          </form>

          <hr>
          <div class="text-center">
            <a href="/register">Créer un compte</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>