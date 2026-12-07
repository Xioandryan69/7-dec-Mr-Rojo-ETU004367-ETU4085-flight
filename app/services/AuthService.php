<?php
class AuthService
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function currentUser(): ?array
    {
        self::startSession();
        return $_SESSION['user'] ?? null;
    }

    public static function isLoggedIn(): bool
    {
        return self::currentUser() !== null;
    }

    public static function roleName(): string
    {
        $user = self::currentUser();
        return $user['role_libelle'] ?? 'Visiteur';
    }

    public static function hasRole(array $allowedRoles): bool
    {
        return in_array(self::roleName(), $allowedRoles, true);
    }

    public static function requireRoles(array $allowedRoles): void
    {
        if (!self::hasRole($allowedRoles)) {
            if (!self::isLoggedIn()) {
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'message' => 'Veuillez vous connecter pour accéder à cette page.'
                ];
                Flight::redirect('/login');
                exit;
            }

            http_response_code(403);
            Flight::render('errors/403', [
                'role' => self::roleName(),
                'allowedRoles' => $allowedRoles,
            ]);
            exit;
        }
    }

    public static function login(array $userRow): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$userRow['id'],
            'nom' => $userRow['nom'],
            'prenom' => $userRow['prenom'],
            'email' => $userRow['email'],
            'role_id' => (int)$userRow['role_id'],
            'role_libelle' => $userRow['role_libelle'] ?? 'Utilisateur',
        ];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}