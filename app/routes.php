<?php
require_once __DIR__ . '/services/AuthService.php';
AuthService::startSession();

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/ShopController.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/UserProfileController.php';

require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/ClientValidator.php';
require_once __DIR__ . '/services/UserService.php';

require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/repositories/ClientRepository.php';
require_once __DIR__ . '/repositories/ProduitRepository.php';
require_once __DIR__ . '/repositories/CommandeRepository.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/services/ImageProduitService.php';
require_once __DIR__ . '/repositories/ImageProduitRepository.php';

// 1. Route par défaut : Boutique Catalogue (Visiteur par défaut + tous rôles)
Flight::route('GET /', ['ShopController', 'index']);

// API AJAX Panier & Commande Multiple
Flight::route('GET /api/cart', ['ShopController', 'getCartAjax']);
Flight::route('POST /api/cart/add-multiple', ['ShopController', 'addMultipleToCartAjax']);
Flight::route('POST /api/cart/remove', ['ShopController', 'removeCartItemAjax']);
Flight::route('POST /api/orders/checkout-multiple', ['ShopController', 'checkoutMultipleAjax']);

// 2. Authentification & Inscription (Inscription = Visiteur uniquement)
Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);
Flight::route('GET /logout', ['AuthController', 'logout']);

Flight::route('GET /register', function () {
    if (AuthService::isLoggedIn()) { Flight::redirect('/'); return; }
    AuthController::showRegister();
});
Flight::route('POST /register', function () {
    if (AuthService::isLoggedIn()) { Flight::redirect('/'); return; }
    AuthController::postRegister();
});
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

Flight::route('GET /profile', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::index();
});
Flight::route('POST /profile', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::update();
});
Flight::route('POST /profile/password', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::updatePassword();
});

// 3. Gestionnaire & Administrateur : CRUD Articles / Produits uniquement
Flight::route('GET /produits/manage', function () {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::manage();
});
Flight::route('GET /produits/@id', ['ProduitController', 'show']);
Flight::route('POST /produits', function () {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::store();
});
Flight::route('POST /produits/@id', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::update((string)$id);
});
Flight::route('POST /produits/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::destroy((string)$id);
});

// 4. Administrateur uniquement : Dashboard, création compte Gestionnaire & droits
Flight::route('GET /dashboard', function () {
    AuthService::requireRoles(['Administrateur']);
    DashboardController::index();
});
Flight::route('GET /dashboard/users', function () {
    AuthService::requireRoles(['Administrateur']);
    DashboardController::users();
});
Flight::route('POST /dashboard/users/create', function () {
    AuthService::requireRoles(['Administrateur']);
    DashboardController::createManager();
});
Flight::route('POST /dashboard/users/@id/role', function ($id) {
    AuthService::requireRoles(['Administrateur']);
    DashboardController::updateUserRole((string)$id);
});

// 5. Clients (Gestionnaire, Administrateur)
Flight::route('GET /clients', function () {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ClientController::index();
});
Flight::route('GET /clients/create', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::createForm();
});
Flight::route('POST /clients', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::store();
});
Flight::route('GET /clients/@id', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::show((string)$id);
});
Flight::route('GET /clients/@id/edit', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::editForm((string)$id);
});
Flight::route('POST /clients/@id', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::update((string)$id);
});
Flight::route('GET /clients/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ClientController::confirmDelete((string)$id);
});
Flight::route('POST /clients/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ClientController::destroy((string)$id);
});

Flight::map('notFound', function () {
    http_response_code(404);
    Flight::render('errors/404');
});
Flight::route('POST /produits/@id/images', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::addImages((string)$id);
});

Flight::route('POST /produits/@id/images/@imgId/replace', function ($id, $imgId) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::replaceImage((string)$id, (string)$imgId);
});

Flight::route('POST /produits/@id/images/@imgId/delete', function ($id, $imgId) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::deleteImage((string)$id, (string)$imgId);
});
Flight::route('GET /commandes', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::index();
});
Flight::route('GET /commandes/create', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::createForm();
});
Flight::route('POST /commandes', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::store();
});
Flight::route('GET /commandes/@id', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::show((string)$id);
});
Flight::route('POST /commandes/@id/status', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    CommandeController::updateStatus((string)$id);
});

// À ajouter juste avant : Flight::route('GET /produits/manage', ...)
Flight::route('GET /produits', function () {
    if (AuthService::hasRole(['Gestionnaire', 'Administrateur'])) {
        Flight::redirect('/produits/manage');
        return;
    }
    ShopController::index();
});
Flight::route('POST /commandes/@id/lignes', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::addLine((string)$id);
});
Flight::route('POST /commandes/@id/lignes/@ligneId', function ($id, $ligneId) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::updateLine((string)$id, (string)$ligneId);
});
Flight::route('POST /commandes/@id/lignes/@ligneId/delete', function ($id, $ligneId) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::deleteLine((string)$id, (string)$ligneId);
});
Flight::route('POST /clients/@id/force-delete', function ($id) {
    AuthService::requireRoles(['Administrateur']);
    ClientController::forceDestroy((string)$id);
});

Flight::route('POST /produits/@id/force-delete', function ($id) {
    AuthService::requireRoles(['Administrateur']);
    ProduitController::forceDestroy((string)$id);
});