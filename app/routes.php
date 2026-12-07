<?php
require_once __DIR__ . '/services/AuthService.php';
AuthService::startSession();

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/ClientValidator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/repositories/ClientRepository.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/repositories/ProduitRepository.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/repositories/CommandeRepository.php';

// Authentification
Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);
Flight::route('GET /logout', ['AuthController', 'logout']);
Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

// Clients : lecture, création et modification accessibles à Utilisateur, Gestionnaire, Administrateur
Flight::route('GET /clients', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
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

// Suppression réservée à Gestionnaire et Administrateur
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
Flight::route('GET /dashboard', function () {
    AuthService::requireRoles(['Gestionnaire', 'Administrateur']);
    DashboardController::index();
});

Flight::route('GET /produits', function () {
    AuthService::requireRoles(['Utilisateur', 'Gestionnaire', 'Administrateur']);
    ProduitController::index();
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