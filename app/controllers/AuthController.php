<?php
class AuthController {

  public static function showRegister() {
    Flight::render('auth/register', [
      'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
      'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
      'success' => false
    ]);
  }

  public static function validateRegisterAjax() {
    header('Content-Type: application/json; charset=utf-8');

    try {
      $pdo  = Flight::db();
      $repo = new UserRepository($pdo);

      $req = Flight::request();

      $input = [
        'nom' => $req->data->nom,
        'prenom' => $req->data->prenom,
        'email' => $req->data->email,
        'password' => $req->data->password,
        'confirm_password' => $req->data->confirm_password,
        'telephone' => $req->data->telephone,
      ];

      $res = Validator::validateRegister($input, $repo);

      Flight::json([
        'ok' => $res['ok'],
        'errors' => $res['errors'],
        'values' => $res['values'],
      ]);
    } catch (Throwable $e) {
      http_response_code(500);
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'Erreur serveur lors de la validation.'],
        'values' => []
      ]);
    }
  }
  public static function postRegister() {
    $pdo  = Flight::db();
    $repo = new UserRepository($pdo);
    $svc  = new UserService($repo);

    $req = Flight::request();

    $input = [
      'nom' => $req->data->nom,
      'prenom' => $req->data->prenom,
      'email' => $req->data->email,
      'password' => $req->data->password,
      'confirm_password' => $req->data->confirm_password,
      'telephone' => $req->data->telephone,
    ];

    $res = Validator::validateRegister($input, $repo);

    if ($res['ok']) {
      $svc->register($res['values'], (string)$input['password']);
      Flight::render('auth/register', [
        'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
        'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
        'success' => true
      ]);
      return;
    }

    Flight::render('auth/register', [
      'values' => $res['values'],
      'errors' => $res['errors'],
      'success' => false
    ]);
  }
  public static function showLogin(): void
  {
    AuthService::startSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    Flight::render('auth/login', [
      'email' => '',
      'error' => '',
      'flash' => $flash,
    ]);
  }
  public static function postLogin(): void
  {
    AuthService::startSession();
    $req = Flight::request();
    $email = trim((string)($req->data->email ?? ''));
    $password = (string)($req->data->password ?? '');

    if ($email === '' || $password === '') {
      Flight::render('auth/login', [
        'email' => $email,
        'error' => 'Veuillez saisir votre adresse e-mail et votre mot de passe.',
        'flash' => null,
      ]);
      return;
    }

    $repo = new UserRepository(Flight::db());
    $user = $repo->findByEmail($email);

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
      Flight::render('auth/login', [
        'email' => $email,
        'error' => 'Identifiants incorrects.',
        'flash' => null,
      ]);
      return;
    }

    if ((int)($user['actif'] ?? 1) !== 1) {
      Flight::render('auth/login', [
        'email' => $email,
        'error' => 'Ce compte est désactivé. Contactez un administrateur.',
        'flash' => null,
      ]);
      return;
    }

    AuthService::login($user);
    $_SESSION['flash'] = [
      'type' => 'success',
      'message' => 'Connexion réussie. Bienvenue ' . $user['prenom'] . ' (' . $user['role_libelle'] . ').'
    ];

    // Rediriger vers son page de son role

    if ($user ['role_libelle'] === 'Administrateur') {

      Flight::redirect('/dashboard');
      
    }else if ($user ['role_libelle'] === 'Gestionnaire'){

      Flight::redirect('/clients');

    }else if ($user ['role_libelle'] === 'Utilisateur') {

      Flight::redirect('/');
    }else{
      Flight::render('auth/login', [
        'email' => $email,
        'error' => 'Vous n avez pas de profil',
        'flash' => null,
      ]);
      return;
    }
  }
  public static function logout(): void
  {
    AuthService::logout();
    AuthService::startSession();
    $_SESSION['flash'] = ['type' => 'info', 'message' => 'Vous êtes déconnecté.'];
    Flight::redirect('/login');
  }
}
