<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ClientController.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/ClientValidator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/repositories/ClientRepository.php';

Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

Flight::route('GET /clients', ['ClientController', 'index']);
Flight::route('GET /clients/create', ['ClientController', 'createForm']);
Flight::route('POST /clients', ['ClientController', 'store']);
Flight::route('GET /clients/@id', ['ClientController', 'show']);
Flight::route('GET /clients/@id/edit', ['ClientController', 'editForm']);
Flight::route('POST /clients/@id', ['ClientController', 'update']);
Flight::route('GET /clients/@id/delete', ['ClientController', 'confirmDelete']);
Flight::route('POST /clients/@id/delete', ['ClientController', 'destroy']);

Flight::map('notFound', function () {
    http_response_code(404);
    Flight::render('errors/404');
});