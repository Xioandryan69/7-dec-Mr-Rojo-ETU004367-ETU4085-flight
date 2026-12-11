<?php
class CommandeController
{
    public static function index(): void
    {
        AuthService::startSession();
        $repo = new CommandeRepository(Flight::db());
        $req = Flight::request();

        $search = trim((string)($req->query->q ?? ''));
        $statut = trim((string)($req->query->statut ?? ''));
        $page = max(1, (int)($req->query->page ?? 1));
        $perPage = defined('PER_PAGE') ? PER_PAGE : 5;
        $user = AuthService::currentUser();
        $userId = AuthService::roleName() === 'Utilisateur' ? (int)$user['id'] : null;

        $total = $repo->countFiltered($search, $statut, $userId);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $commandes = $repo->findPaginated($perPage, $offset, $search, $statut, $userId);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('commandes/index', [
            'commandes' => $commandes,
            'search' => $search,
            'statut' => $statut,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $flash,
            'role' => AuthService::roleName(),
            'canManage' => AuthService::hasRole(['Gestionnaire', 'Administrateur']),
        ]);
    }

    public static function show(string $id): void
    {
        $user = AuthService::currentUser();
        $userId = AuthService::roleName() === 'Utilisateur' ? (int)$user['id'] : null;
        $order = (new CommandeRepository(Flight::db()))->findDetailedOrder((int)$id, $userId);

        if ($order === null) {
            Flight::notFound();
            return;
        }

        Flight::render('commandes/show', [
            'commande' => $order['commande'],
            'lignes' => $order['lignes'],
            'canManage' => AuthService::hasRole(['Gestionnaire', 'Administrateur']),
            'flash' => $_SESSION['flash'] ?? null,
        ]);
        unset($_SESSION['flash']);
    }

    public static function updateStatus(string $id): void
    {
        $status = trim((string)(Flight::request()->data->statut ?? ''));
        try {
            (new CommandeRepository(Flight::db()))->changeStatus((int)$id, $status);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Le statut de la commande a été mis à jour.',
            ];
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        Flight::redirect('/commandes/' . (int)$id);
    }

    public static function createForm(): void
    {
        AuthService::startSession();
        $repo = new CommandeRepository(Flight::db());

        Flight::render('commandes/create', [
            'clients' => $repo->getActiveClients(),
            'produits' => $repo->getActiveProduits(),
            'error' => '',
        ]);
    }

    public static function store(): void
    {
        AuthService::startSession();
        $repo = new CommandeRepository(Flight::db());
        $req = Flight::request();

        $clientId = (int)($req->data->client_id ?? 0);
        $prodIds = (array)($req->data->produit_id ?? []);
        $quantities = (array)($req->data->quantite ?? []);

        if ($clientId <= 0) {
            Flight::render('commandes/create', [
                'clients' => $repo->getActiveClients(),
                'produits' => $repo->getActiveProduits(),
                'error' => 'Veuillez sélectionner un client.',
            ]);
            return;
        }

        // Regrouper les quantités par produit si sélectionné plusieurs fois
        $aggregated = [];
        foreach ($prodIds as $idx => $pid) {
            $pidInt = (int)$pid;
            $qtyInt = (int)($quantities[$idx] ?? 0);
            if ($pidInt > 0 && $qtyInt > 0) {
                $aggregated[$pidInt] = ($aggregated[$pidInt] ?? 0) + $qtyInt;
            }
        }

        $items = [];
        foreach ($aggregated as $pidInt => $qtyInt) {
            $items[] = ['produit_id' => $pidInt, 'quantite' => $qtyInt];
        }

        try {
            $user = AuthService::currentUser();
            $repo->createOrderWithLines($clientId, $user['id'] ?? null, $items);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Commande enregistrée et stock mis à jour.'];
            Flight::redirect('/commandes');
        } catch (Throwable $e) {
            Flight::render('commandes/create', [
                'clients' => $repo->getActiveClients(),
                'produits' => $repo->getActiveProduits(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}