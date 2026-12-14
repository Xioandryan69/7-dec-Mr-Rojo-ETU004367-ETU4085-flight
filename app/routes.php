<?php
require_once __DIR__ . '/services/AuthService.php';
AuthService::startSession();

require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/TokenModel.php';
require_once __DIR__ . '/models/AuditLogModel.php';
require_once __DIR__ . '/models/OrderStatusHistoryModel.php';

require_once __DIR__ . '/services/MailerService.php';
require_once __DIR__ . '/services/AuditService.php';
require_once __DIR__ . '/services/OrderWorkflowService.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/ClientValidator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/ImageProduitService.php';

require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/repositories/ClientRepository.php';
require_once __DIR__ . '/repositories/ProduitRepository.php';
require_once __DIR__ . '/repositories/CommandeRepository.php';
require_once __DIR__ . '/repositories/ImageProduitRepository.php';

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/controllers/ShopController.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/UserProfileController.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/controllers/AdminAuditController.php';

// 1. Boutique Catalogue
Flight::route('GET /', ['ShopController', 'index']);

// API AJAX Panier & Commande Multiple
Flight::route('GET /api/cart', ['ShopController', 'getCartAjax']);
Flight::route('POST /api/cart/add-multiple', ['ShopController', 'addMultipleToCartAjax']);
Flight::route('POST /api/cart/remove', ['ShopController', 'removeCartItemAjax']);
Flight::route('POST /api/orders/checkout-multiple', function () {
    if (AuthService::isLoggedIn() && !AuthService::isEmailVerified()) {
        http_response_code(403);
        Flight::json(['ok' => false, 'message' => 'Veuillez vérifier votre adresse e-mail avant de valider une commande.']);
        return;
    }
    ShopController::checkoutMultipleAjax();
});
// 2. Authentification, Inscription, Mot de passe oublié & Vérification e-mail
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

Flight::route('GET /forgot-password', ['AuthController', 'showForgotPassword']);
Flight::route('POST /forgot-password', ['AuthController', 'handleForgotPassword']);
Flight::route('GET /reset-password', ['AuthController', 'showResetPassword']);
Flight::route('POST /reset-password', ['AuthController', 'handleResetPassword']);
Flight::route('GET /verify-email', ['AuthController', 'verifyEmail']);
Flight::route('GET /verify-email/notice', ['AuthController', 'showVerifyNotice']);
Flight::route('POST /verify-email/resend', ['AuthController', 'resendVerification']);

// Profil utilisateur
Flight::route('GET /profile', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::index();
});
Flight::route('POST /profile', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::update();
});
Flight::route('POST /profile/email', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ProfileController::requestEmailChange();
});
Flight::route('POST /profile/password', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    UserProfileController::updatePassword();
});

// 3. Produits & Images
Flight::route('GET /produits', function () {
    if (AuthService::hasRole(['Gestionnaire', 'Administrateur'])) {
        Flight::redirect('/produits/manage');
        return;
    }
    ShopController::index();
});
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
    ProduitController::update((string) $id);
});
Flight::route('POST /produits/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::destroy((string) $id);
});
Flight::route('POST /produits/@id/force-delete', function ($id) {
    AuthService::requireRoles(['Administrateur']);
    ProduitController::forceDestroy((string) $id);
});
Flight::route('POST /produits/@id/images', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::addImages((string) $id);
});
Flight::route('POST /produits/@id/images/@imgId/replace', function ($id, $imgId) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::replaceImage((string) $id, (string) $imgId);
});
Flight::route('POST /produits/@id/images/@imgId/delete', function ($id, $imgId) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ProduitController::deleteImage((string) $id, (string) $imgId);
});

// 4. Administration : Dashboard, Comptes, Rôles & Journal d'audit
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
    DashboardController::updateUserRole((string) $id);
});
Flight::route('GET /admin/journal', function () {
    AuthService::requireRoles(['Administrateur']);
    $controller = new AdminAuditController(new AuditLogModel(Flight::db()));
    $controller->index();
});

// 5. Clients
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
    ClientController::show((string) $id);
});
Flight::route('GET /clients/@id/edit', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::editForm((string) $id);
});
Flight::route('POST /clients/@id', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ClientController::update((string) $id);
});
Flight::route('GET /clients/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ClientController::confirmDelete((string) $id);
});
Flight::route('POST /clients/@id/delete', function ($id) {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    ClientController::destroy((string) $id);
});
Flight::route('POST /clients/@id/force-delete', function ($id) {
    AuthService::requireRoles(['Administrateur']);
    ClientController::forceDestroy((string) $id);
});

// 6. Commandes & Lignes
Flight::route('GET /commandes', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::index();
});
Flight::route('GET /commandes/create', function() {
    AuthService::requireVerifiedEmail();
    $controller = new CommandeController();
    $controller->createForm();
});
Flight::route('POST /commandes', function () {
    AuthService::requireVerifiedEmail();
    CommandeController::store();
});
Flight::route('GET /commandes/@id', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::show((string) $id);
});
Flight::route('POST /commandes/@id/status', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::updateStatus((string) $id);
});
Flight::route('POST /commandes/@id/lignes', function ($id) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::addLine((string) $id);
});
Flight::route('POST /commandes/@id/lignes/@ligneId', function ($id, $ligneId) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::updateLine((string) $id, (string) $ligneId);
});
Flight::route('POST /commandes/@id/lignes/@ligneId/delete', function ($id, $ligneId) {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    CommandeController::deleteLine((string) $id, (string) $ligneId);
});
