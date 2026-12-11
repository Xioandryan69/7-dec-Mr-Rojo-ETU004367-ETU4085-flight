<?php
class UserProfileController
{
    public static function index(): void
    {
        $user = AuthService::currentUser();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('profile/index', [
            'pageTitle' => 'Mon profil',
            'values' => [
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'email' => $user['email'],
            ],
            'errors' => [],
            'flash' => $flash,
        ]);
    }

    public static function update(): void
    {
        $user = AuthService::currentUser();
        $userId = (int)$user['id'];
        $req = Flight::request();
        $values = [
            'nom' => trim((string)($req->data->nom ?? '')),
            'prenom' => trim((string)($req->data->prenom ?? '')),
            'email' => trim((string)($req->data->email ?? '')),
        ];
        $errors = [];

        if (mb_strlen($values['nom']) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        }
        if (mb_strlen($values['prenom']) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }

        $repo = new UserRepository(Flight::db());
        if (!isset($errors['email']) && $repo->emailExistsForAnotherUser($values['email'], $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors !== []) {
            self::renderForm($values, $errors);
            return;
        }

        $repo->updateProfile($userId, $values['nom'], $values['prenom'], $values['email']);
        $updatedUser = $repo->findByEmail($values['email']);
        if ($updatedUser === null) {
            throw new RuntimeException('Le compte mis à jour est introuvable.');
        }

        AuthService::login($updatedUser);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre profil a été mis à jour.'];
        Flight::redirect('/profile');
    }

    public static function updatePassword(): void
    {
        $user = AuthService::currentUser();
        $userId = (int)$user['id'];
        $req = Flight::request();
        $currentPassword = (string)($req->data->current_password ?? '');
        $newPassword = (string)($req->data->new_password ?? '');
        $confirmation = (string)($req->data->confirm_password ?? '');
        $errors = [];

        $repo = new UserRepository(Flight::db());
        $record = $repo->findById($userId);
        if (!$record || !password_verify($currentPassword, (string)$record['password_hash'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($newPassword !== $confirmation) {
            $errors['confirm_password'] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            self::renderForm([
                'nom' => $user['nom'],
                'prenom' => $user['prenom'],
                'email' => $user['email'],
            ], $errors);
            return;
        }

        $repo->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre mot de passe a été changé.'];
        Flight::redirect('/profile');
    }

    private static function renderForm(array $values, array $errors): void
    {
        Flight::render('profile/index', [
            'pageTitle' => 'Mon profil',
            'values' => $values,
            'errors' => $errors,
            'flash' => null,
        ]);
    }
}
