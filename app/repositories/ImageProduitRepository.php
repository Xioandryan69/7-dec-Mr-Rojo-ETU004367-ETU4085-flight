<?php
class ImageProduitRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByProduitId(int $produitId, array $produitFallback = []): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM images_produit
            WHERE produit_id = :pid
            ORDER BY est_principale DESC, ordre ASC, id ASC
        ");
        $stmt->execute([':pid' => $produitId]);
        $rows = $stmt->fetchAll();

        if (!empty($rows)) {
            return $rows;
        }

        // Aucune image en base : crée/retourne une image par défaut
        $libelle = $produitFallback['libelle'] ?? ('Produit #' . $produitId);
        $ref = $produitFallback['reference'] ?? ('PAP-' . $produitId);
        $defaultPath = ImageProduitService::ensureDefaultImage(
            $libelle,
            $ref,
            'default-prod-' . $produitId . '.svg'
        );

        return [[
            'id' => 0,
            'produit_id' => $produitId,
            'chemin_image' => $defaultPath,
            'est_principale' => 1,
            'ordre' => 1,
            'alt_texte' => $libelle,
            'is_default' => true,
        ]];
    }

    public function findAllGroupedByProduit(): array
    {
        $rows = $this->pdo->query("
            SELECT * FROM images_produit
            ORDER BY produit_id ASC, est_principale DESC, ordre ASC, id ASC
        ")->fetchAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int)$r['produit_id']][] = $r;
        }
        return $grouped;
    }

    public function addImage(int $produitId, string $cheminImage, bool $setPrincipale = false, ?string $altTexte = null): int
    {
        if ($setPrincipale) {
            $this->pdo->prepare("UPDATE images_produit SET est_principale = 0 WHERE produit_id = :pid")
                      ->execute([':pid' => $produitId]);
        }

        $stmtOrdre = $this->pdo->prepare("SELECT COALESCE(MAX(ordre), 0) + 1 FROM images_produit WHERE produit_id = :pid");
        $stmtOrdre->execute([':pid' => $produitId]);
        $nextOrdre = (int)$stmtOrdre->fetchColumn();

        $stmt = $this->pdo->prepare("
            INSERT INTO images_produit (produit_id, chemin_image, est_principale, ordre, alt_texte)
            VALUES (:pid, :chemin, :principale, :ordre, :alt)
        ");
        $stmt->execute([
            ':pid' => $produitId,
            ':chemin' => $cheminImage,
            ':principale' => $setPrincipale ? 1 : 0,
            ':ordre' => $nextOrdre,
            ':alt' => $altTexte,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Remplace une image existante (ou en crée une si imageId = 0) et met à jour alt_texte / est_principale.
     */
    public function replaceImage(int $imageId, int $produitId, ?string $newCheminImage, ?string $altTexte = null, ?bool $setPrincipale = null): bool
    {
        if ($setPrincipale === true) {
            $this->pdo->prepare("UPDATE images_produit SET est_principale = 0 WHERE produit_id = :pid")
                      ->execute([':pid' => $produitId]);
        }

        if ($imageId <= 0) {
            if ($newCheminImage === null) return false;
            $this->addImage($produitId, $newCheminImage, $setPrincipale ?? true, $altTexte);
            return true;
        }

        $stmtOld = $this->pdo->prepare("SELECT chemin_image FROM images_produit WHERE id = :id AND produit_id = :pid");
        $stmtOld->execute([':id' => $imageId, ':pid' => $produitId]);
        $old = $stmtOld->fetch();
        if (!$old) return false;

        $cheminFinal = $newCheminImage ?? $old['chemin_image'];

        // Supprime l'ancien fichier uploadé s'il est remplacé par un nouveau
        if ($newCheminImage !== null && str_starts_with((string)$old['chemin_image'], '/uploads/produits/prod_')) {
            $oldDisk = __DIR__ . '/../../public' . $old['chemin_image'];
            if (is_file($oldDisk)) {
                @unlink($oldDisk);
            }
        }

        $sql = "UPDATE images_produit SET chemin_image = :chemin";
        $params = [':chemin' => $cheminFinal, ':id' => $imageId, ':pid' => $produitId];

        if ($altTexte !== null) {
            $sql .= ", alt_texte = :alt";
            $params[':alt'] = $altTexte;
        }
        if ($setPrincipale !== null) {
            $sql .= ", est_principale = :prin";
            $params[':prin'] = $setPrincipale ? 1 : 0;
        }

        $sql .= " WHERE id = :id AND produit_id = :pid";
        return $this->pdo->prepare($sql)->execute($params);
    }

    public function deleteImage(int $imageId, int $produitId): bool
    {
        $stmt = $this->pdo->prepare("SELECT chemin_image, est_principale FROM images_produit WHERE id = :id AND produit_id = :pid");
        $stmt->execute([':id' => $imageId, ':pid' => $produitId]);
        $row = $stmt->fetch();
        if (!$row) return false;

        if (str_starts_with((string)$row['chemin_image'], '/uploads/produits/prod_')) {
            $disk = __DIR__ . '/../../public' . $row['chemin_image'];
            if (is_file($disk)) {
                @unlink($disk);
            }
        }

        $this->pdo->prepare("DELETE FROM images_produit WHERE id = :id AND produit_id = :pid")
                  ->execute([':id' => $imageId, ':pid' => $produitId]);

        // Si l'image supprimée était principale, promouvoit la suivante
        if ((int)$row['est_principale'] === 1) {
            $this->pdo->prepare("
                UPDATE images_produit SET est_principale = 1
                WHERE id = (SELECT id FROM images_produit WHERE produit_id = :pid ORDER BY ordre ASC, id ASC LIMIT 1)
            ")->execute([':pid' => $produitId]);
        }

        return true;
    }
}