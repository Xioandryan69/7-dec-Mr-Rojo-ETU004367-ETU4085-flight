<?php

class ProfileController
{
    public static function requestEmailChange(): void
    {
        AuthService::startSession();
        $current = AuthService::currentUser();
        $userId = (int) $current['id'];
        $newEmail = trim((string) (Flight::request()->data->email ?? ''));

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Veuillez saisir une adresse e-mail valide.'];
            Flight::redirect('/profile');
            return;
        }

        $pdo = Flight::db();
        $userModel = new UserModel($pdo);
        $existing = $userModel->findByEmail($newEmail);
        if ($existing && (int) $existing['id'] !== $userId) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Cette adresse e-mail est déjà utilisée.'];
            Flight::redirect('/profile');
            return;
        }

        $userModel->setPendingEmail($userId, $newEmail);

        $tokenModel = new TokenModel($pdo);
        $mailer = new MailerService();
        $rawToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        $tokenModel->createToken($userId, hash('sha256', $rawToken), 'verify_email', $expiresAt);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        $verifyUrl = $scheme . '://' . $host . '/verify-email?token=' . urlencode($rawToken);
        $mailer->sendEmailVerificationLink($newEmail, $verifyUrl, true);

        $refreshed = $userModel->findById($userId);
        if ($refreshed) {
            AuthService::login($refreshed);
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Un lien de confirmation a été envoyé à la nouvelle adresse. Votre adresse actuelle reste active jusqu\'à validation.',
        ];
        Flight::redirect('/profile');
    }
}