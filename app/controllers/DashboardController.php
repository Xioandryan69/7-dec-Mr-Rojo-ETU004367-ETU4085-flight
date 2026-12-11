<?php
class DashboardController
{
    public static function index(): void
    {
        $pdo = Flight::db();
        $stats = [
            'produits' => (int)$pdo->query("SELECT COUNT(*) FROM Produit WHERE deleted_at IS NULL")->fetchColumn(),
            'clients' => (int)$pdo->query("SELECT COUNT(*) FROM Client WHERE deleted_at IS NULL")->fetchColumn(),
            'commandes' => (int)$pdo->query("SELECT COUNT(*) FROM Commande WHERE deleted_at IS NULL")->fetchColumn(),
            'ca_total' => (float)$pdo->query("SELECT COALESCE(SUM(total_ttc),0) FROM Commande WHERE deleted_at IS NULL")->fetchColumn(),
        ];

        $users = $pdo->query("
            SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.actif, u.role_id, r.libelle AS role_libelle
            FROM Users u INNER JOIN Role r ON r.id = u.role_id
            ORDER BY u.id ASC
        ")->fetchAll();

        $roles = $pdo->query("SELECT * FROM Role WHERE id > 1 ORDER BY id ASC")->fetchAll();
        $recentOrders = (new CommandeRepository($pdo))->getRecentOrders(8);

        Flight::render('dashboard/index', [
            'pageTitle' => 'Dashboard Administrateur',
            'stats' => $stats,
            'users' => $users,
            'roles' => $roles,
            'recentOrders' => $recentOrders,
            'flash' => $_SESSION['flash'] ?? null,
        ]);
        unset($_SESSION['flash']);
    }

    public static function createManager(): void
    {
        $req = Flight::request();
        $pdo = Flight::db();
        $repo = new UserRepository($pdo);
        $svc = new UserService($repo);

        $values = [
            'nom' => trim((string)$req->data->nom),
            'prenom' => trim((string)$req->data->prenom),
            'email' => trim((string)$req->data->email),
            'telephone' => preg_replace('/\s+/', '', (string)$req->data->telephone),
        ];
        $roleId = (int)($req->data->role_id ?? 3); // 3 = Gestionnaire par défaut
        $password = (string)$req->data->password;

        if ($repo->emailExists($values['email'])) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Cet email existe déjà.'];
            Flight::redirect('/dashboard');
            return;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $repo->create($values['nom'], $values['prenom'], $values['email'], $hash, $values['telephone'], $roleId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Compte créé avec succès par l’administrateur.'];
        Flight::redirect('/dashboard');
    }

    public static function updateUserRole(string $id): void
    {
        $pdo = Flight::db();
        $req = Flight::request();
        $roleId = (int)$req->data->role_id;
        $actif = isset($req->data->actif) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE Users SET role_id = :rid, actif = :actif, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        $stmt->execute([':rid' => $roleId, ':actif' => $actif, ':id' => (int)$id]);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Droits utilisateur mis à jour.'];
        Flight::redirect('/dashboard');
    }

    public static function users(): void {

        $pdo = Flight::db();
        $stats = [
            'produits' => (int)$pdo->query("SELECT COUNT(*) FROM Produit WHERE deleted_at IS NULL")->fetchColumn(),
            'clients' => (int)$pdo->query("SELECT COUNT(*) FROM Client WHERE deleted_at IS NULL")->fetchColumn(),
            'commandes' => (int)$pdo->query("SELECT COUNT(*) FROM Commande WHERE deleted_at IS NULL")->fetchColumn(),
            'ca_total' => (float)$pdo->query("SELECT COALESCE(SUM(total_ttc),0) FROM Commande WHERE deleted_at IS NULL")->fetchColumn(),
        ];

        $users = $pdo->query("
            SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.actif, u.role_id, r.libelle AS role_libelle
            FROM Users u INNER JOIN Role r ON r.id = u.role_id
            ORDER BY u.id ASC
        ")->fetchAll();

        $roles = $pdo->query("SELECT * FROM Role WHERE id > 1 ORDER BY id ASC")->fetchAll();
        $recentOrders = (new CommandeRepository($pdo))->getRecentOrders(8);

        Flight::render('dashboard/users', [
            'pageTitle' => 'Dashboard Administrateur',
            'stats' => $stats,
            'users' => $users,
            'roles' => $roles,
            'recentOrders' => $recentOrders,
            'flash' => $_SESSION['flash'] ?? null,
        ]);
        unset($_SESSION['flash']);
    }
}