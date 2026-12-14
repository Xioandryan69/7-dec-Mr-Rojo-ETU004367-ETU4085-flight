<?php

class AuthController
{
    private static function audit(): AuditService
    {
        return new AuditService(new AuditLogModel(Flight::db()));
    }

    private static function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        return $scheme . '://' . $host;
    }

    public static function showLogin(): void
    {
        AuthService::startSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('auth/login', [
            'pageTitle' => 'Connexion — Papeterie',
            'flash' => $flash,
            'error' => null,
        ]);
    }

    public static function postLogin(): void
    {
        AuthService::startSession();
        $pdo = Flight::db();
        $userModel = new UserModel($pdo);
        $audit = self::audit();

        $email = trim((string) (Flight::request()->data->email ?? ''));
        $password = (string) (Flight::request()->data->password ?? '');
        $user = $email !== '' ? $userModel->findByEmail($email) : null;

        if (!$user || (int) ($user['actif'] ?? 0) !== 1 || !password_verify($password, (string) $user['password_hash'])) {
            $audit->log(
                'LOGIN_FAILED',
                $user ? (int) $user['id'] : null,
                'user',
                $user ? (string) $user['id'] : $email,
                ['email_attempted' => $email, 'reason' => !$user ? 'unknown_email' : ((int) $user['actif'] !== 1 ? 'inactive_account' : 'invalid_password')]
            );

            Flight::render('auth/login', [
                'pageTitle' => 'Connexion — Papeterie',
                'flash' => null,
                'error' => 'Identifiants invalides ou compte désactivé.',
            ]);
            return;
        }

        AuthService::login($user);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Connexion réussie.'];
        Flight::redirect('/');
    }

    public static function logout(): void
    {
        AuthService::logout();
        Flight::redirect('/login');
    }

    public static function showRegister(): void
    {
        AuthService::startSession();
        Flight::render('auth/register', [
            'pageTitle' => 'Inscription — Papeterie',
            'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''],
            'errors' => [],
            'success' => false,
        ]);
    }

    public static function validateRegisterAjax(): void
    {
        $repo = new UserRepository(Flight::db());
        $data = (array) Flight::request()->data->getData();
        $result = Validator::validateRegister($data, $repo);
        Flight::json($result);
    }

    public static function postRegister(): void
    {
        AuthService::startSession();
        $pdo = Flight::db();
        $repo = new UserRepository($pdo);
        $data = (array) Flight::request()->data->getData();
        $result = Validator::validateRegister($data, $repo);

        if (!$result['ok']) {
            Flight::render('auth/register', [
                'pageTitle' => 'Inscription — Papeterie',
                'values' => $result['values'],
                'errors' => $result['errors'],
                'success' => false,
            ]);
            return;
        }

        $service = new UserService($repo);
        $userId = (int) $service->register($result['values'], (string) ($data['password'] ?? ''));

        // Génération du jeton de vérification d'e-mail
        $tokenModel = new TokenModel($pdo);
        $mailer = new MailerService();
        $rawToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);
        $tokenModel->createToken($userId, hash('sha256', $rawToken), 'verify_email', $expiresAt);
        $verifyUrl = self::baseUrl() . '/verify-email?token=' . urlencode($rawToken);
        $mailer->sendEmailVerificationLink($result['values']['email'], $verifyUrl, false);

        $userRow = (new UserModel($pdo))->findById($userId);
        if ($userRow) {
            AuthService::login($userRow);
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Inscription réussie ! Un lien de vérification a été envoyé à votre adresse e-mail.',
        ];
        Flight::redirect('/verify-email/notice');
    }

    public static function showForgotPassword(): void
    {
        AuthService::startSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('auth/forgot_password', [
            'pageTitle' => 'Mot de passe oublié — Papeterie',
            'flash' => $flash,
        ]);
    }

    public static function handleForgotPassword(): void
    {
        AuthService::startSession();
        $pdo = Flight::db();
        $userModel = new UserModel($pdo);
        $tokenModel = new TokenModel($pdo);
        $mailer = new MailerService();

        $email = trim((string) (Flight::request()->data->email ?? ''));
        $genericMessage = 'Si cette adresse e-mail est associée à un compte, un lien de réinitialisation vient d\'être envoyé.';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $userModel->findByEmail($email);
            if ($user) {
                $userId = (int) $user['id'];
                if ($tokenModel->countRecentRequests($userId, 'reset_password', 15) < 3) {
                    $rawToken = bin2hex(random_bytes(32));
                    $expiresAt = date('Y-m-d H:i:s', time() + 3600);
                    $tokenModel->createToken($userId, hash('sha256', $rawToken), 'reset_password', $expiresAt);
                    $resetUrl = self::baseUrl() . '/reset-password?token=' . urlencode($rawToken);
                    $mailer->sendPasswordResetLink((string) $user['email'], $resetUrl, $expiresAt);
                }
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => $genericMessage];
        Flight::redirect('/forgot-password');
    }

    public static function showResetPassword(): void
    {
        AuthService::startSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $token = (string) (Flight::request()->query->token ?? '');
        Flight::render('auth/reset_password', [
            'pageTitle' => 'Nouveau mot de passe — Papeterie',
            'token' => $token,
            'flash' => $flash,
        ]);
    }

    public static function handleResetPassword(): void
    {
        AuthService::startSession();
        $pdo = Flight::db();
        $userModel = new UserModel($pdo);
        $tokenModel = new TokenModel($pdo);

        $rawToken = trim((string) (Flight::request()->data->token ?? ''));
        $password = (string) (Flight::request()->data->password ?? '');
        $passwordConfirm = (string) (Flight::request()->data->password_confirm ?? '');

        if ($rawToken === '' || strlen($password) < 8 || $password !== $passwordConfirm) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Jeton invalide ou mots de passe non concordants (8 caractères minimum).',
            ];
            Flight::redirect('/reset-password?token=' . urlencode($rawToken));
            return;
        }

        $tokenRow = $tokenModel->findValidToken(hash('sha256', $rawToken), 'reset_password');
        if (!$tokenRow) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Ce lien de réinitialisation est invalide, expiré ou déjà utilisé.',
            ];
            Flight::redirect('/forgot-password');
            return;
        }

        $userId = (int) $tokenRow['user_id'];
        $userModel->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        $tokenModel->markAsUsed((int) $tokenRow['id']);

        self::audit()->log('PASSWORD_RESET', $userId, 'user', (string) $userId, ['method' => 'token']);

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Votre mot de passe a été mis à jour. Vous pouvez vous connecter.',
        ];
        Flight::redirect('/login');
    }

    public static function showVerifyNotice(): void
    {
        AuthService::startSession();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('auth/verify_notice', [
            'pageTitle' => 'Vérification e-mail — Papeterie',
            'user' => AuthService::currentUser(),
            'flash' => $flash,
        ]);
    }

    public static function verifyEmail(): void
    {
        AuthService::startSession();
        $rawToken = trim((string) (Flight::request()->query->token ?? ''));
        if ($rawToken === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Jeton de vérification manquant.'];
            Flight::redirect('/login');
            return;
        }

        $pdo = Flight::db();
        $tokenModel = new TokenModel($pdo);
        $userModel = new UserModel($pdo);

        $tokenRow = $tokenModel->findValidToken(hash('sha256', $rawToken), 'verify_email');
        if (!$tokenRow) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Ce lien de vérification est invalide, expiré ou déjà utilisé.',
            ];
            Flight::redirect('/verify-email/notice');
            return;
        }

        $userId = (int) $tokenRow['user_id'];
        $userModel->markEmailAsVerified($userId);
        $tokenModel->markAsUsed((int) $tokenRow['id']);

        $updatedUser = $userModel->findById($userId);
        if ($updatedUser && AuthService::isLoggedIn() && (int) AuthService::currentUser()['id'] === $userId) {
            AuthService::login($updatedUser);
        }

        self::audit()->log('EMAIL_VERIFIED', $userId, 'user', (string) $userId, ['email' => $updatedUser['email'] ?? '']);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre adresse e-mail a bien été vérifiée.'];
        Flight::redirect(AuthService::isLoggedIn() ? '/profile' : '/login');
    }

    public static function resendVerification(): void
    {
        AuthService::startSession();
        $pdo = Flight::db();
        $userModel = new UserModel($pdo);
        $tokenModel = new TokenModel($pdo);
        $mailer = new MailerService();

        $email = trim((string) (Flight::request()->data->email ?? ''));
        $current = AuthService::currentUser();
        $user = $current ? $userModel->findById((int) $current['id']) : ($email !== '' ? $userModel->findByEmail($email) : null);

        if ($user) {
            $userId = (int) $user['id'];
            if ($tokenModel->countRecentRequests($userId, 'verify_email', 15) < 3) {
                $rawToken = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', time() + 86400);
                $targetEmail = !empty($user['pending_email']) ? (string) $user['pending_email'] : (string) $user['email'];
                $tokenModel->createToken($userId, hash('sha256', $rawToken), 'verify_email', $expiresAt);
                $verifyUrl = self::baseUrl() . '/verify-email?token=' . urlencode($rawToken);
                $mailer->sendEmailVerificationLink($targetEmail, $verifyUrl, !empty($user['pending_email']));
            }
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Si le compte existe, un nouveau lien de vérification a été envoyé.',
        ];
        Flight::redirect('/verify-email/notice');
    }
}