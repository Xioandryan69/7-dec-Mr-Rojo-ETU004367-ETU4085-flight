<?php

class AuthMiddleware
{
    private UserModel $userModel;

    public function __construct(UserModel $userModel)
    {
        $this->userModel = $userModel;
    }

    public function requireLogin(): bool
    {
        if (empty($_SESSION['user_id'])) {
            $_SESSION['flash_error'] = 'Veuillez vous connecter pour accéder à cette page.';
            Flight::redirect('/login');
            return false;
        }

        return true;
    }

    public function requireVerifiedEmail(): bool
    {
        if (!$this->requireLogin()) {
            return false;
        }

        $user = $this->userModel->findById((int) $_SESSION['user_id']);
        if (!$user || empty($user['email_verified_at'])) {
            $_SESSION['flash_error'] = 'Votre adresse e-mail doit être vérifiée pour effectuer cette action.';
            Flight::redirect('/verify-email/notice');
            return false;
        }

        return true;
    }
}