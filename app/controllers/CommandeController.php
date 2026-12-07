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

        $total = $repo->countFiltered($search, $statut);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $commandes = $repo->findPaginated($perPage, $offset, $search, $statut);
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
        ]);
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