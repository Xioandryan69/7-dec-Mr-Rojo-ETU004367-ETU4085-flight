<?php
class ShopController
{
    public static function index(): void
    {
        $repo = new ProduitRepository(Flight::db());
        $req = Flight::request();

        $filters = [
            'q' => $req->query->q ?? '',
            'categorie_id' => $req->query->categorie_id ?? '',
            'prix_min' => $req->query->prix_min ?? '',
            'prix_max' => $req->query->prix_max ?? '',
            'en_stock' => $req->query->en_stock ?? '',
            'sort' => $req->query->sort ?? '',
        ];

        $produits = $repo->findFiltered($filters);
        $categories = $repo->getCategories();

        $imgRepo = new ImageProduitRepository(Flight::db());
        $groupedImages = $imgRepo->findAllGroupedByProduit();

        foreach ($produits as &$prod) {
            $pid = (int) $prod['id'];
            if (!empty($groupedImages[$pid])) {
                $prod['images'] = $groupedImages[$pid];
            } else {
                $defaultPath = ImageProduitService::ensureDefaultImage(
                    $prod['libelle'],
                    $prod['reference'],
                    'default-prod-' . $pid . '.svg'
                );
                $prod['images'] = [
                    [
                        'id' => 0,
                        'produit_id' => $pid,
                        'chemin_image' => $defaultPath,
                        'est_principale' => 1,
                        'alt_texte' => $prod['libelle'],
                    ]
                ];
            }
        }
        unset($prod);

        Flight::render('shop/index', [
            'pageTitle' => 'Catalogue Papeterie — Kibo Style',
            'produits' => $produits,
            'categories' => $categories,
            'selectedCat' => $filters['categorie_id'],
            'filters' => $filters,
        ]);
    }

    // AJAX : Récupérer l'état du panier
    public static function getCartAjax(): void
    {
        AuthService::startSession();
        $cart = array_values($_SESSION['cart'] ?? []);
        $total = array_reduce($cart, fn($acc, $i) => $acc + ($i['prix_unitaire'] * $i['quantite']), 0.0);
        $count = array_sum(array_column($cart, 'quantite'));

        Flight::json(['ok' => true, 'items' => $cart, 'total' => $total, 'count' => $count]);
    }

    // AJAX : Ajouter 1 ou PLUSIEURS produits d'un coup au panier
    public static function addMultipleToCartAjax(): void
    {
        AuthService::startSession();
        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $items = $payload['items'] ?? [];

        if (empty($items) && isset($payload['produit_id'])) {
            $items = [['produit_id' => (int) $payload['produit_id'], 'quantite' => (int) ($payload['quantite'] ?? 1)]];
        }

        $repo = new ProduitRepository(Flight::db());
        if (!isset($_SESSION['cart']))
            $_SESSION['cart'] = [];

        $addedCount = 0;
        foreach ($items as $entry) {
            $pid = (int) ($entry['produit_id'] ?? 0);
            $qte = (int) ($entry['quantite'] ?? 0);
            if ($pid <= 0 || $qte <= 0)
                continue;

            $prod = $repo->findById($pid);
            if (!$prod || (int) $prod['stock'] <= 0)
                continue;

            $currentQty = $_SESSION['cart'][$pid]['quantite'] ?? 0;
            $newQty = min((int) $prod['stock'], $currentQty + $qte);

            $_SESSION['cart'][$pid] = [
                'produit_id' => $pid,
                'reference' => $prod['reference'],
                'libelle' => $prod['libelle'],
                'prix_unitaire' => (float) $prod['prix_unitaire'],
                'stock_max' => (int) $prod['stock'],
                'quantite' => $newQty,
            ];
            $addedCount++;
        }

        self::getCartAjax();
    }

    // AJAX : Supprimer un article ou vider le panier
    public static function removeCartItemAjax(): void
    {
        AuthService::startSession();
        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if (!empty($payload['clear'])) {
            $_SESSION['cart'] = [];
        } elseif (!empty($payload['produit_id'])) {
            unset($_SESSION['cart'][(int) $payload['produit_id']]);
        }
        self::getCartAjax();
    }

    // AJAX : Validation de la commande multiple en base SQLite
    public static function checkoutMultipleAjax(): void
    {
        AuthService::startSession();
        if (!AuthService::isLoggedIn()) {
            http_response_code(401);
            Flight::json(['ok' => false, 'message' => 'Veuillez vous connecter pour valider une commande.']);
            return;
        }

        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $clientId = (int) ($payload['client_id'] ?? 0);
        $cart = array_values($_SESSION['cart'] ?? []);

        if ($clientId <= 0) {
            http_response_code(422);
            Flight::json(['ok' => false, 'message' => 'Veuillez sélectionner un client.']);
            return;
        }
        if (empty($cart)) {
            http_response_code(422);
            Flight::json(['ok' => false, 'message' => 'Votre panier est vide.']);
            return;
        }

        try {
            $cmdRepo = new CommandeRepository(Flight::db());
            $user = AuthService::currentUser();
            $res = $cmdRepo->createMultipleOrder($clientId, $user['id'] ?? null, $cart);
            $_SESSION['cart'] = [];

            Flight::json([
                'ok' => true,
                'message' => "Commande {$res['numero']} enregistrée (" . number_format($res['total_ttc'], 0, ',', ' ') . " Ar).",
                'order' => $res,
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            Flight::json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }
}