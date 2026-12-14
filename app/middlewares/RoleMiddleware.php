<?php

class RoleMiddleware
{
    private UserModel $userModel;

    public function __construct(UserModel $userModel)
    {
        $this->userModel = $userModel;
    }

public static function requireRole(array $allowedRoles): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user'])) {
        Flight::redirect('/login');
        exit;
    }

    $user = $_SESSION['user'];
    $userRole = $user['role_libelle'] ?? $user['role'] ?? 'Utilisateur';

    if (!in_array($userRole, $allowedRoles, true)) {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        http_response_code(403);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Accès refusé. Permissions insuffisantes.']);
        } else {
            $title = 'Accès refusé';
            require __DIR__ . '/../views/errors/403.php';
        }
        exit;
    }
}
}