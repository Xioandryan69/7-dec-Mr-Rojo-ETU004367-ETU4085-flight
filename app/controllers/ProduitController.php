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

    // Ajouter une ou plusieurs images à un produit existant
    public static function addImages(string $id): void
    {
        $pid = (int)$id;
        $imgRepo = new ImageProduitRepository(Flight::db());
        $files = ImageProduitService::normalizeMultiFiles($_FILES['images'] ?? null);
        $alt = trim((string)($_POST['alt_texte'] ?? '')) ?: null;

        $added = 0;
        foreach ($files as $idx => $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $path = ImageProduitService::saveUploadedFile($file);
            if ($path) {
                $imgRepo->addImage($pid, $path, $idx === 0 && !empty($_POST['set_first_main']), $alt);
                $added++;
            }
        }

        $_SESSION['flash'] = [
            'type' => $added > 0 ? 'success' : 'warning',
            'message' => $added > 0 ? "{$added} image(s) ajoutée(s) au produit." : "Aucune image sélectionnée."
        ];
        Flight::redirect('/produits/manage?edit=' . $pid);
    }

    // Modifier / remplacer une image existante
    public static function replaceImage(string $id, string $imageId): void
    {
        $pid = (int)$id;
        $imgId = (int)$imageId;
        $imgRepo = new ImageProduitRepository(Flight::db());

        $newPath = null;
        if (!empty($_FILES['replacement_image']) && ($_FILES['replacement_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newPath = ImageProduitService::saveUploadedFile($_FILES['replacement_image']);
        }

        $alt = isset($_POST['alt_texte']) ? trim((string)$_POST['alt_texte']) : null;
        $makeMain = !empty($_POST['est_principale']) ? true : null;

        $imgRepo->replaceImage($imgId, $pid, $newPath, $alt, $makeMain);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Image mise à jour / remplacée.'];
        Flight::redirect('/produits/manage?edit=' . $pid);
    }

    // Supprimer une image d'un produit
    public static function deleteImage(string $id, string $imageId): void
    {
        $imgRepo = new ImageProduitRepository(Flight::db());
        $imgRepo->deleteImage((int)$imageId, (int)$id);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Image supprimée.'];
        Flight::redirect('/produits/manage?edit=' . (int)$id);
    }
}