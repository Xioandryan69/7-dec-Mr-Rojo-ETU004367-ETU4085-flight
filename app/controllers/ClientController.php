<?php
class ClientController
{
    private static function makeRepo(): ClientRepository
    {
        return new ClientRepository(Flight::db());
    }

    public static function index(): void
    {
        $repo = self::makeRepo();
        $req = Flight::request();

        $search = trim((string)($req->query->q ?? ''));
        $typeId = isset($req->query->type_id) && $req->query->type_id !== '' ? (int)$req->query->type_id : null;
        $page = max(1, (int)($req->query->page ?? 1));
        $perPage = defined('PER_PAGE') ? PER_PAGE : 5;

        $total = $repo->countFiltered($search, $typeId);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $clients = $repo->findPaginated($perPage, $offset, $search, $typeId);
        $types = $repo->getTypesClients();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('clients/index', [
            'clients' => $clients,
            'types' => $types,
            'search' => $search,
            'typeId' => $typeId,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $flash,
        ]);
    }

    public static function show(string $id): void
    {
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        $client = $repo->findById((int)$id);

        if (!$client) {
            Flight::notFound();
            return;
        }

        $orders = $repo->findOrdersByClientId((int)$id);

        Flight::render('clients/show', [
            'client' => $client,
            'orders' => $orders,
        ]);
    }

    public static function createForm(): void
    {
        $repo = self::makeRepo();
        Flight::render('clients/form', [
            'mode' => 'create',
            'clientId' => null,
            'types' => $repo->getTypesClients(),
            'values' => [
                'nom' => '',
                'prenom' => '',
                'email' => '',
                'telephone' => '',
                'adresse' => '',
                'type_client_id' => 1,
            ],
            'errors' => [],
        ]);
    }
    public static function store(): void
    {
        $repo = self::makeRepo();
        $data = (array)Flight::request()->data->getData();
        $result = ClientValidator::validate($data, $repo);

        if (!$result['ok']) {
            Flight::render('clients/form', [
                'mode' => 'create',
                'clientId' => null,
                'types' => $repo->getTypesClients(),
                'values' => $result['values'],
                'errors' => $result['errors'],
            ]);
            return;
        }

        $newId = $repo->create($result['values']);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Client créé avec succès.'];
        Flight::redirect('/clients/' . $newId);
    }
    public static function editForm(string $id): void
    {
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        $client = $repo->findById((int)$id);
        if (!$client) {
            Flight::notFound();
            return;
        }

        Flight::render('clients/form', [
            'mode' => 'edit',
            'clientId' => (int)$id,
            'types' => $repo->getTypesClients(),
            'values' => [
                'nom' => $client['nom'],
                'prenom' => $client['prenom'] ?? '',
                'email' => $client['email'] ?? '',
                'telephone' => $client['telephone'] ?? '',
                'adresse' => $client['adresse'] ?? '',
                'type_client_id' => (int)$client['type_client_id'],
            ],
            'errors' => [],
        ]);
    }
    public static function update(string $id): void
    {
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        $client = $repo->findById((int)$id);
        if (!$client) {
            Flight::notFound();
            return;
        }

        $data = (array)Flight::request()->data->getData();
        $result = ClientValidator::validate($data, $repo, (int)$id);

        if (!$result['ok']) {
            Flight::render('clients/form', [
                'mode' => 'edit',
                'clientId' => (int)$id,
                'types' => $repo->getTypesClients(),
                'values' => $result['values'],
                'errors' => $result['errors'],
            ]);
            return;
        }

        $repo->update((int)$id, $result['values']);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Client mis à jour avec succès.'];
        Flight::redirect('/clients/' . (int)$id);
    }
    public static function confirmDelete(string $id): void
    {
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        $client = $repo->findById((int)$id);
        if (!$client) {
            Flight::notFound();
            return;
        }

        Flight::render('clients/delete', ['client' => $client]);
    }
    public static function destroy(string $id): void
    {
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        $client = $repo->findById((int)$id);
        if (!$client) {
            Flight::notFound();
            return;
        }

        $repo->softDelete((int)$id);
        $actor = AuthService::currentUser();
        (new AuditService(new AuditLogModel(Flight::db())))->log(
            'SOFT_DELETE',
            $actor['id'] ?? null,
            'client',
            (string) $id,
            ['nom' => $client['nom'], 'prenom' => $client['prenom'] ?? '']
        );
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Client supprimé (archivé).'];
        Flight::redirect('/clients');
    }

    public static function forceDestroy(string $id): void
    {
        AuthService::requireRoles(['Administrateur']);
        if (!ctype_digit($id)) {
            Flight::notFound();
            return;
        }

        $repo = self::makeRepo();
        try {
            $deleted = $repo->hardDelete((int)$id);
            $actor = AuthService::currentUser();
            (new AuditService(new AuditLogModel(Flight::db())))->log(
                'HARD_DELETE',
                $actor['id'] ?? null,
                'client',
                (string) $id,
                ['permanent' => true]
            );
            if (!$deleted) {
                Flight::notFound();
                return;
            }
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Client supprimé définitivement.'];
        } catch (PDOException $e) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Suppression définitive impossible : des commandes sont liées à ce client.'
            ];
        }
        Flight::redirect('/clients');
    }
}