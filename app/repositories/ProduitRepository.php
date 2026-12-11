<?php
class ProduitRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getCategories(): array
    {
        return $this->pdo->query("SELECT * FROM CategorieProduit ORDER BY libelle ASC")->fetchAll();
    }

    public function findFiltered(array $filters = []): array
    {
        $where = ["p.deleted_at IS NULL"];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = "(p.libelle LIKE :q OR p.reference LIKE :q OR p.description LIKE :q)";
            $params[':q'] = '%' . trim($filters['q']) . '%';
        }
        if (!empty($filters['categorie_id'])) {
            $where[] = "p.categorie_id = :cat";
            $params[':cat'] = (int)$filters['categorie_id'];
        }
        if (isset($filters['prix_min']) && $filters['prix_min'] !== '') {
            $where[] = "p.prix_unitaire >= :pmin";
            $params[':pmin'] = (float)$filters['prix_min'];
        }
        if (isset($filters['prix_max']) && $filters['prix_max'] !== '') {
            $where[] = "p.prix_unitaire <= :pmax";
            $params[':pmax'] = (float)$filters['prix_max'];
        }
        if (!empty($filters['en_stock'])) {
            $where[] = "p.stock > 0";
        }

        $orderBy = "p.id DESC";
        if (($filters['sort'] ?? '') === 'prix_asc') $orderBy = "p.prix_unitaire ASC";
        if (($filters['sort'] ?? '') === 'prix_desc') $orderBy = "p.prix_unitaire DESC";

        $sql = "
            SELECT p.*, c.libelle AS categorie_libelle
            FROM Produit p
            INNER JOIN CategorieProduit c ON c.id = p.categorie_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.libelle AS categorie_libelle
            FROM Produit p
            INNER JOIN CategorieProduit c ON c.id = p.categorie_id
            WHERE p.id = :id AND p.deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO Produit (reference, libelle, description, prix_unitaire, stock, categorie_id)
            VALUES (:ref, :lib, :desc, :prix, :stock, :cat)
        ");
        $stmt->execute([
            ':ref' => trim($data['reference']),
            ':lib' => trim($data['libelle']),
            ':desc' => trim($data['description'] ?? ''),
            ':prix' => (float)$data['prix_unitaire'],
            ':stock' => (int)$data['stock'],
            ':cat' => (int)$data['categorie_id'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data, ?int $userId = null): bool
    {
        $old = $this->findById($id);
        if (!$old) return false;

        $newPrice = (float)$data['prix_unitaire'];
        if ((float)$old['prix_unitaire'] !== $newPrice) {
            $hist = $this->pdo->prepare("
                INSERT INTO HistoriqueProduit (produit_id, ancien_prix, nouveau_prix, modifie_par_user_id)
                VALUES (:pid, :oldp, :newp, :uid)
            ");
            $hist->execute([
                ':pid' => $id,
                ':oldp' => (float)$old['prix_unitaire'],
                ':newp' => $newPrice,
                ':uid' => $userId,
            ]);
        }

        $stmt = $this->pdo->prepare("
            UPDATE Produit
            SET reference = :ref, libelle = :lib, description = :desc,
                prix_unitaire = :prix, stock = :stock, categorie_id = :cat,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL
        ");
        return $stmt->execute([
            ':id' => $id,
            ':ref' => trim($data['reference']),
            ':lib' => trim($data['libelle']),
            ':desc' => trim($data['description'] ?? ''),
            ':prix' => $newPrice,
            ':stock' => (int)$data['stock'],
            ':cat' => (int)$data['categorie_id'],
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE Produit SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function hardDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM Produit WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}