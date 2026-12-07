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
        return $this->pdo->query("SELECT id, libelle FROM CategorieProduit ORDER BY libelle ASC")->fetchAll();
    }

    public function countFiltered(string $search = '', ?int $categorieId = null): int
    {
        [$whereSql, $params] = $this->buildWhere($search, $categorieId);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM Produit p {$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findFiltered(
        int $limit,
        int $offset,
        string $search = '',
        ?int $categorieId = null,
        string $sort = 'id',
        string $dir = 'DESC'
    ): array {
        [$whereSql, $params] = $this->buildWhere($search, $categorieId);

        $allowedSort = [
            'id' => 'p.id',
            'libelle' => 'p.libelle',
            'prix_unitaire' => 'p.prix_unitaire',
            'stock' => 'p.stock',
        ];
        $orderCol = $allowedSort[$sort] ?? 'p.id';
        $orderDir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "
            SELECT
                p.id,
                p.reference,
                p.libelle,
                p.description,
                p.prix_unitaire,
                p.stock,
                p.categorie_id,
                c.libelle AS categorie_libelle
            FROM Produit p
            INNER JOIN CategorieProduit c ON c.id = p.categorie_id
            {$whereSql}
            ORDER BY {$orderCol} {$orderDir}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT p.*, c.libelle AS categorie_libelle
            FROM Produit p
            INNER JOIN CategorieProduit c ON c.id = p.categorie_id
            WHERE p.id = :id AND p.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPriceHistory(int $produitId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT ancien_prix, nouveau_prix, date_changement
            FROM HistoriqueProduit
            WHERE produit_id = :id
            ORDER BY date_changement DESC, id DESC
        ");
        $stmt->execute([':id' => $produitId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO Produit (reference, libelle, description, prix_unitaire, stock, categorie_id)
            VALUES (:reference, :libelle, :description, :prix_unitaire, :stock, :categorie_id)
        ");
        $stmt->execute([
            ':reference' => $data['reference'],
            ':libelle' => $data['libelle'],
            ':description' => $data['description'] !== '' ? $data['description'] : null,
            ':prix_unitaire' => (float)$data['prix_unitaire'],
            ':stock' => (int)$data['stock'],
            ':categorie_id' => (int)$data['categorie_id'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateWithHistory(int $id, array $oldProduct, array $newData, ?int $userId = null): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                UPDATE Produit
                SET reference = :reference,
                    libelle = :libelle,
                    description = :description,
                    prix_unitaire = :prix_unitaire,
                    stock = :stock,
                    categorie_id = :categorie_id,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND deleted_at IS NULL
            ");
            $stmt->execute([
                ':id' => $id,
                ':reference' => $newData['reference'],
                ':libelle' => $newData['libelle'],
                ':description' => $newData['description'] !== '' ? $newData['description'] : null,
                ':prix_unitaire' => (float)$newData['prix_unitaire'],
                ':stock' => (int)$newData['stock'],
                ':categorie_id' => (int)$newData['categorie_id'],
            ]);

            if ((float)$oldProduct['prix_unitaire'] !== (float)$newData['prix_unitaire']) {
                $hist = $this->pdo->prepare("
                    INSERT INTO HistoriqueProduit (produit_id, ancien_prix, nouveau_prix, modifie_par_user_id)
                    VALUES (:produit_id, :ancien_prix, :nouveau_prix, :user_id)
                ");
                $hist->execute([
                    ':produit_id' => $id,
                    ':ancien_prix' => (float)$oldProduct['prix_unitaire'],
                    ':nouveau_prix' => (float)$newData['prix_unitaire'],
                    ':user_id' => $userId,
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function buildWhere(string $search, ?int $categorieId): array
    {
        $where = ["p.deleted_at IS NULL"];
        $params = [];

        if ($search !== '') {
            $where[] = "(p.reference LIKE :q OR p.libelle LIKE :q OR p.description LIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }
        if ($categorieId !== null && $categorieId > 0) {
            $where[] = "p.categorie_id = :cat_id";
            $params[':cat_id'] = $categorieId;
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }
}