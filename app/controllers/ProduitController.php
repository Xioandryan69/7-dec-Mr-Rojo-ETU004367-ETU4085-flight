<?php
class ProduitController
{
    public static function manage(): void
    {
        $repo = new ProduitRepository(Flight::db());
        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
        $editProduit = $editId ? $repo->findById($editId) : null;

        Flight::render('produits/manage', [
            'pageTitle' => 'CRUD Articles — Gestionnaire',
            'produits' => $repo->findFiltered(),
            'categories' => $repo->getCategories(),
            'editProduit' => $editProduit,
            'flash' => $_SESSION['flash'] ?? null,
        ]);
        unset($_SESSION['flash']);
    }

    public static function store(): void
    {
        $repo = new ProduitRepository(Flight::db());
        $data = (array)Flight::request()->data->getData();
        $repo->create($data);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Article ajouté au catalogue.'];
        Flight::redirect('/produits/manage');
    }

    public static function update(string $id): void
    {
        $repo = new ProduitRepository(Flight::db());
        $data = (array)Flight::request()->data->getData();
        $user = AuthService::currentUser();
        $repo->update((int)$id, $data, $user['id'] ?? null);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Article mis à jour avec succès.'];
        Flight::redirect('/produits/manage');
    }

    public static function destroy(string $id): void
    {
        $repo = new ProduitRepository(Flight::db());
        $repo->softDelete((int)$id);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Article supprimé du catalogue.'];
        Flight::redirect('/produits/manage');
    }
}