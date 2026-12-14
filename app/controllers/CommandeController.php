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

        self::renderCreateForm($repo);
    }

    public static function store(): void
    {
        AuthService::startSession();
        $repo = new CommandeRepository(Flight::db());
        $req = Flight::request();
        $clientIdValue = $req->data->client_id ?? '';
        $productIds = $req->data->produit_id ?? [];
        $quantities = $req->data->quantite ?? [];
        $values = [
            'client_id' => is_scalar($clientIdValue) ? (string) $clientIdValue : '',
            'produit_id' => is_array($productIds)
                ? array_map(static fn($value): string => is_scalar($value) ? (string) $value : '', $productIds)
                : [],
            'quantite' => is_array($quantities)
                ? array_map(static fn($value): string => is_scalar($value) ? (string) $value : '', $quantities)
                : [],
        ];

        try {
            $clientId = filter_var($clientIdValue, FILTER_VALIDATE_INT);
            if ($clientId === false || $clientId <= 0) {
                throw new InvalidArgumentException('Veuillez sélectionner un client valide.');
            }
            if (!is_array($productIds) || !is_array($quantities)
                || array_keys($productIds) !== array_keys($quantities)) {
                throw new InvalidArgumentException('Les lignes de commande sont incomplètes. Vérifiez chaque produit et sa quantité.');
            }

            $items = [];
            foreach ($productIds as $index => $productIdValue) {
                $quantityValue = $quantities[$index];
                $productEmpty = $productIdValue === '' || $productIdValue === null;
                $quantityEmpty = $quantityValue === '' || $quantityValue === null;
                if ($productEmpty && $quantityEmpty) {
                    continue;
                }

                $productId = filter_var($productIdValue, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
                if ($productId === false || $productId <= 0 || $quantity === false || $quantity <= 0) {
                    throw new InvalidArgumentException('Chaque ligne renseignée doit contenir un produit et une quantité entière positive.');
                }
                $items[] = ['produit_id' => $productId, 'quantite' => $quantity];
            }

            $user = AuthService::currentUser();
            $repo->createOrderWithLines($clientId, $user['id'] ?? null, $items);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Commande enregistrée et stock mis à jour.'];
            Flight::redirect('/commandes');
        } catch (InvalidArgumentException | RuntimeException $e) {
            self::renderCreateForm($repo, $e->getMessage(), $values);
        }
    }

    private static function renderCreateForm(
        CommandeRepository $repo,
        string $error = '',
        array $values = []
    ): void {
        Flight::render('commandes/create', [
            'clients' => $repo->getActiveClients(),
            'produits' => $repo->getActiveProduits(),
            'error' => $error,
            'values' => $values + ['client_id' => '', 'produit_id' => [], 'quantite' => []],
        ]);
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