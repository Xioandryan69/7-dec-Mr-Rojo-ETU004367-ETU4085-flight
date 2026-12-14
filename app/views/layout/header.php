<?php
if (!function_exists('e')) {
  function e($v)
  {
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
  }
}
$currentUser = AuthService::currentUser();
$role = AuthService::roleName(); // 'Visiteur' par défaut
$cart = $_SESSION['cart'] ?? [];
$cartCount = array_sum(array_column($cart, 'quantite'));
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$baseUrl = ''; // Mettre '/public' si besoin selon VirtualHost
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Papeterie Kibo-Style — Antananarivo') ?></title>
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/kibo-offline.css">
</head>

<body>

  <header class="kibo-header">
    <div class="kibo-topbar">
      <span>📍 Papeterie & Fournitures — Antananarivo | Livraison rapide</span>
      <span>
        Identifiant :
        <strong>
          <?= $currentUser ? e($currentUser['prenom'] . ' ' . $currentUser['nom']) : 'Visiteur Invité' ?>
        </strong>
        (Rôle : <u><?= e($role) ?></u>)
      </span>
    </div>

    <div class="kibo-navbar">
      <div style="display:flex; align-items:center; gap:0.6rem;">
        <button type="button" class="btn-kibo btn-kibo-outline mobile-menu-btn" id="toggleSidebarBtn">☰ Filtres</button>
        <a href="<?= $baseUrl ?>/" class="kibo-brand">
          <span class="kibo-brand-badge">KIBO</span>
          <span>PAPETERIE</span>
        </a>
      </div>

      <!-- Barre de recherche globale -->
      <form method="get" action="<?= $baseUrl ?>/" class="kibo-search" data-debounced-search>
        <input type="text" name="q" id="globalSearchInput"
          placeholder="Rechercher cahier, ramette A4, stylo, référence..." value="<?= e($_GET['q'] ?? '') ?>">
        <?php if (!empty($_GET['categorie_id'])): ?>
          <input type="hidden" name="categorie_id" value="<?= (int) $_GET['categorie_id'] ?>">
        <?php endif; ?>
        <button type="submit">Rechercher</button>
      </form>

      <!-- Actions droite : Identifiant, Login/Register/Logout, Panier -->
      <div class="kibo-actions">
        <span class="role-pill role-<?= e($role) ?>">
          👤 <?= $currentUser ? e($currentUser['prenom']) : 'Visiteur' ?>
        </span>

        <?php if (!$currentUser): ?>
          <a href="<?= $baseUrl ?>/login" class="btn-kibo btn-kibo-outline">Connexion</a>
          <a href="<?= $baseUrl ?>/register" class="btn-kibo btn-kibo-primary">Inscription</a>
        <?php else: ?>
          <a href="<?= $baseUrl ?>/profile" class="btn-kibo btn-kibo-outline">Mon profil</a>
          <a href="<?= $baseUrl ?>/logout" class="btn-kibo btn-kibo-outline">Déconnexion</a>
        <?php endif; ?>

        <!-- Panier (0 par défaut pour Visiteur) -->
        <button type="button" class="btn-kibo cart-btn" id="openCartBtn" aria-expanded="false" aria-controls="cartDrawer">
          🛒 Panier <span class="cart-badge" id="headerCartCount"><?= (int) $cartCount ?></span>
        </button>
      </div>
    </div>
  </header>

  <div class="kibo-wrapper">
    <!-- SIDEBAR GÉNÉRALISÉE & RESTRICTIONS PAR RÔLE -->
    <aside class="kibo-sidebar" id="kiboSidebar">
      <div class="sidebar-section">
        <div class="sidebar-title">Navigation Boutique</div>
        <ul class="sidebar-menu">
          <li><a href="<?= $baseUrl ?>/" class="<?= $currentUri === '/' ? 'active' : '' ?>">🏪 Catalogue Papeterie</a>
          </li>
          <?php if (AuthService::hasRole(['Utilisateur', 'Gestionnaire', 'Administrateur'])): ?>
            <li><a href="<?= $baseUrl ?>/clients"
                class="<?= str_starts_with($currentUri, '/clients') ? 'active' : '' ?>">👥 Gestion Clients</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Section Gestionnaire & Admin : CRUD Produits -->
      <?php if (AuthService::hasRole(['Gestionnaire', 'Administrateur'])): ?>
        <div class="sidebar-section">
          <div class="sidebar-title">Navigation Boutique</div>
          <ul class="sidebar-menu">
            <li><a href="<?= $baseUrl ?>/" class="<?= $currentUri === '/' ? 'active' : '' ?>">🏪 Catalogue Papeterie</a>
            </li>
            <?php if (AuthService::hasRole(['Utilisateur', 'Gestionnaire', 'Administrateur'])): ?>
              <li><a href="<?= $baseUrl ?>/commandes"
                  class="<?= str_starts_with($currentUri, '/commandes') ? 'active' : '' ?>">📦 Commandes</a></li>
              <li><a href="<?= $baseUrl ?>/clients"
                  class="<?= str_starts_with($currentUri, '/clients') ? 'active' : '' ?>">👥 Gestion Clients</a></li>
            <?php endif; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- Section Administrateur uniquement : Dashboard & Droits -->
      <?php if (AuthService::hasRole(['Administrateur'])): ?>
        <?php if (AuthService::hasRole(['Administrateur'])): ?>
          <div class="sidebar-section">
            <div class="sidebar-title">Administration</div>
            <ul class="sidebar-menu">
              <li><a href="<?= $baseUrl ?>/dashboard" class="<?= $currentUri === '/dashboard' ? 'active' : '' ?>">📊
                  Dashboard & Stats</a></li>
              <li><a href="<?= $baseUrl ?>/dashboard/users"
                  class="<?= str_starts_with($currentUri, '/dashboard/users') ? 'active' : '' ?>">🛡️ Comptes & Rôles</a>
              </li>
              <li><a href="<?= $baseUrl ?>/admin/journal"
                  class="<?= str_starts_with($currentUri, '/admin/journal') ? 'active' : '' ?>">📜 Journal d'audit</a></li>
            </ul>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- Filtres catalogue (affichés si $categories est disponible) -->
      <?php if (!empty($categories)): ?>
        <div class="sidebar-section">
          <div class="sidebar-title">Catégories</div>
          <ul class="sidebar-menu">
            <li>
              <a href="<?= $baseUrl ?>/" class="<?= empty($selectedCat) ? 'active' : '' ?>">Toutes les catégories</a>
            </li>
            <?php foreach ($categories as $cat): ?>
              <li>
                <a href="<?= $baseUrl ?>/?categorie_id=<?= (int) $cat['id'] ?>"
                  class="<?= ((int) ($selectedCat ?? 0) === (int) $cat['id']) ? 'active' : '' ?>">
                  <?= e($cat['libelle']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="sidebar-section">
          <div class="sidebar-title">Filtrer par Prix (Ar)</div>
          <form method="get" action="<?= $baseUrl ?>/">
            <?php if (!empty($_GET['q'])): ?><input type="hidden" name="q" value="<?= e($_GET['q']) ?>"><?php endif; ?>
            <?php if (!empty($selectedCat)): ?><input type="hidden" name="categorie_id"
                value="<?= (int) $selectedCat ?>"><?php endif; ?>
            <div style="display:flex; gap:0.4rem; margin-bottom:0.5rem;">
              <input type="number" name="prix_min" class="form-control-kibo" placeholder="Min"
                value="<?= e($_GET['prix_min'] ?? '') ?>">
              <input type="number" name="prix_max" class="form-control-kibo" placeholder="Max"
                value="<?= e($_GET['prix_max'] ?? '') ?>">
            </div>
            <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.85rem; margin-bottom:0.6rem;">
              <input type="checkbox" name="en_stock" value="1" <?= !empty($_GET['en_stock']) ? 'checked' : '' ?>> En stock
              uniquement
            </label>
            <button type="submit" class="btn-kibo btn-kibo-primary" style="width:100%; justify-content:center;">Appliquer
              filtres</button>
          </form>
        </div>
      <?php endif; ?>
    </aside>

    <main class="kibo-main">