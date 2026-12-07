<?php
class ProduitController
{
    public static function index(): void
    {
        AuthService::startSession();
        $repo = new ProduitRepository(Flight::db());
        $req = Flight::request();

        $search = trim((string)($req->query->q ?? ''));
        $catId = isset($req->query->categorie_id) && $req->query->categorie_id !== '' ? (int)$req->query->categorie_id : null;
        $sort = (string)($req->query->sort ?? 'id');
        $dir = (string)($req->query->dir ?? 'DESC');
        $page = max(1, (int)($req->query->page ?? 1));
        $perPage = defined('PER_PAGE') ? PER_PAGE : 5;

        $total = $repo->countFiltered($search, $catId);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $produits = $repo->findFiltered($perPage, $offset, $search, $catId, $sort, $dir);
        $categories = $repo->getCategories();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('produits/index', [
            'produits' => $produits,
            'categories' => $categories,
            'search' => $search,
            'categorieId' => $catId,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $flash,
            'role' => AuthService::roleName(),
        ]);
    }
}