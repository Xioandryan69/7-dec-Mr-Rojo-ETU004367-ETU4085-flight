<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>403 — Accès refusé</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5 text-center">
  <h1 class="display-4 text-danger">403</h1>
  <p class="lead">Votre rôle actuel (<strong><?= htmlspecialchars($role ?? 'Visiteur', ENT_QUOTES, 'UTF-8') ?></strong>) ne permet pas d'effectuer cette action.</p>
  <a href="/clients" class="btn btn-primary">Retour à la liste des clients</a>
  <a href="/logout" class="btn btn-outline-secondary">Changer de compte</a>
</div>
</body>
</html>