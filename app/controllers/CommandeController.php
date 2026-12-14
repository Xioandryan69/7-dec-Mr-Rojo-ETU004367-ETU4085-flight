<?php
class CommandeController
{
    public static function index(): void
    {
        AuthService::startSession();
        $repo = new CommandeRepository(Flight::db());
        $req = Flight::request();

        $search = trim((string) ($req->query->q ?? ''));
        $statut = trim((string) ($req->query->statut ?? ''));
        $page = max(1, (int) ($req->query->page ?? 1));
        $perPage = defined('PER_PAGE') ? PER_PAGE : 5;
        $user = AuthService::currentUser();
        $userId = AuthService::roleName() === 'Utilisateur' ? (int) $user['id'] : null;

        $total = $repo->countFiltered($search, $statut, $userId);
        $totalPages = max(1, (int) ceil($total / $perPage));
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
        AuthService::startSession();
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $pdo = Flight::db();
        $repo = new CommandeRepository($pdo);
        $user = AuthService::currentUser();
        $userId = AuthService::roleName() === 'Utilisateur' ? (int) $user['id'] : null;
        $order = $repo->findDetailedOrder((int) $id, $userId);

        if ($order === null) {
            Flight::notFound();
            return;
        }

        $canEditLines = !in_array($order['commande']['statut'], ['LIVREE', 'ANNULEE'], true);
        $statusHistory = (new OrderStatusHistoryModel($pdo))->getHistoryByOrderId((int) $id);
        $allowedNextStatuses = (new OrderWorkflowService())->getAllowedNextStatuses(
            (string) $order['commande']['statut'],
            AuthService::roleName()
        );

        Flight::render('commandes/show', [
            'commande' => $order['commande'],
            'lignes' => $order['lignes'],
            'statusHistory' => $statusHistory,
            'allowedNextStatuses' => $allowedNextStatuses,
            'produits' => $canEditLines ? $repo->getActiveProduits() : [],
            'canEditLines' => $canEditLines,
            'canManage' => AuthService::hasRole(['Gestionnaire', 'Administrateur']),
            'flash' => $_SESSION['flash'] ?? null,
        ]);
        unset($_SESSION['flash']);
    }

    public static function updateStatus(string $id): void
    {
        AuthService::startSession();
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $pdo = Flight::db();
        $repo = new CommandeRepository($pdo);
        self::assertOrderAccess((int) $id, $repo);

        $status = trim((string) (Flight::request()->data->statut ?? ''));
        $user = AuthService::currentUser();
        $role = AuthService::roleName();

        try {
            $repo->changeStatus((int) $id, $status, isset($user['id']) ? (int) $user['id'] : null, $role);
            (new AuditService(new AuditLogModel($pdo)))->log(
                'ORDER_STATUS_CHANGE',
                isset($user['id']) ? (int) $user['id'] : null,
                'commande',
                (string) (int) $id,
                ['new_status' => $status]
            );
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Le statut de la commande a été mis à jour.',
            ];
        } catch (RuntimeException $e) {
            if ($e->getCode() === 403) {
                http_response_code(403);
                Flight::render('errors/403', ['role' => $role]);
                return;
            }
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        } catch (InvalidArgumentException | DomainException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        Flight::redirect('/commandes/' . (int) $id);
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

        $clientId = (int) ($req->data->client_id ?? 0);
        $prodIds = (array) ($req->data->produit_id ?? []);
        $quantities = (array) ($req->data->quantite ?? []);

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
            $pidInt = (int) $pid;
            $qtyInt = (int) ($quantities[$idx] ?? 0);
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

    private static function currentUserId(): ?int
    {
        $user = AuthService::currentUser();
        return isset($user['id']) ? (int) $user['id'] : null;
    }

    private static function assertOrderAccess(int $commandeId, CommandeRepository $repo): array
    {
        $commande = $repo->findById($commandeId);
        if (!$commande) {
            Flight::notFound();
            exit;
        }

        if (AuthService::roleName() === 'Utilisateur') {
            $userId = self::currentUserId();
            if ($userId === null || (int) ($commande['user_id'] ?? 0) !== $userId) {
                http_response_code(403);
                Flight::render('errors/403', [
                    'role' => AuthService::roleName(),
                    'allowedRoles' => ['Propriétaire de la commande', 'Gestionnaire', 'Administrateur'],
                ]);
                exit;
            }
        }

        return $commande;
    }

    public static function addLine(string $id): void
    {
        AuthService::startSession();
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = new CommandeRepository(Flight::db());
        self::assertOrderAccess((int) $id, $repo);

        $produitId = (int) (Flight::request()->data->produit_id ?? 0);
        $quantite = (int) (Flight::request()->data->quantite ?? 0);
        $ownerFilter = AuthService::roleName() === 'Utilisateur' ? self::currentUserId() : null;

        try {
            $repo->addOrIncrementLine((int) $id, $produitId, $quantite, $ownerFilter);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ligne ajoutée et total mis à jour.'];
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        Flight::redirect('/commandes/' . (int) $id);
    }

    public static function updateLine(string $id, string $ligneId): void
    {
        AuthService::startSession();
        if (!ctype_digit($id) || !ctype_digit($ligneId)) {
            Flight::notFound();
            return;
        }

        $repo = new CommandeRepository(Flight::db());
        self::assertOrderAccess((int) $id, $repo);

        $quantite = (int) (Flight::request()->data->quantite ?? 0);
        $ownerFilter = AuthService::roleName() === 'Utilisateur' ? self::currentUserId() : null;

        try {
            $repo->updateLineQuantity((int) $id, (int) $ligneId, $quantite, $ownerFilter);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Quantité mise à jour et total recalculé.'];
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        Flight::redirect('/commandes/' . (int) $id);
    }

    public static function deleteLine(string $id, string $ligneId): void
    {
        AuthService::startSession();
        if (!ctype_digit($id) || !ctype_digit($ligneId)) {
            Flight::notFound();
            return;
        }

        $repo = new CommandeRepository(Flight::db());
        self::assertOrderAccess((int) $id, $repo);

        $ownerFilter = AuthService::roleName() === 'Utilisateur' ? self::currentUserId() : null;

        try {
            $repo->deleteLine((int) $id, (int) $ligneId, $ownerFilter);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ligne supprimée et total recalculé.'];
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        Flight::redirect('/commandes/' . (int) $id);
    }
}