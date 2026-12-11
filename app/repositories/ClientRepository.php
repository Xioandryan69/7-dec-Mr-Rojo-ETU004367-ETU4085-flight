<?php
class ClientRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getTypesClients(): array
    {
        $stmt = $this->pdo->query("SELECT id, libelle FROM TypeClient ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function countFiltered(string $search = '', ?int $typeId = null): int
    {
        [$whereSql, $params] = $this->buildFilterClause($search, $typeId);
        $sql = "SELECT COUNT(*) FROM Client c {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findPaginated(int $limit, int $offset, string $search = '', ?int $typeId = null): array
    {
        [$whereSql, $params] = $this->buildFilterClause($search, $typeId);

        $sql = "
            SELECT
                c.id,
                c.nom,
                c.prenom,
                c.email,
                c.telephone,
                c.adresse,
                c.type_client_id,
                t.libelle AS type_libelle,
                c.created_at
            FROM Client c
            INNER JOIN TypeClient t ON t.id = c.type_client_id
            {$whereSql}
            ORDER BY c.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                c.*,
                t.libelle AS type_libelle
            FROM Client c
            INNER JOIN TypeClient t ON t.id = c.type_client_id
            WHERE c.id = :id AND c.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findOrdersByClientId(int $clientId): array
    {
        $sql = "
            SELECT id, numero_commande, statut, total_ttc, date_commande
            FROM Commande
            WHERE client_id = :client_id AND deleted_at IS NULL
            ORDER BY date_commande DESC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        return $stmt->fetchAll();
    }

    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        if ($email === '') {
            return false;
        }
        $sql = "SELECT 1 FROM Client WHERE LOWER(email) = LOWER(:email) AND deleted_at IS NULL";
        $params = [':email' => $email];

        if ($ignoreId !== null) {
            $sql .= " AND id != :id";
            $params[':id'] = $ignoreId;
        }

        $sql .= " LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO Client (nom, prenom, email, telephone, adresse, type_client_id)
            VALUES (:nom, :prenom, :email, :telephone, :adresse, :type_client_id)
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'] !== '' ? $data['prenom'] : null,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            ':adresse' => $data['adresse'] !== '' ? $data['adresse'] : null,
            ':type_client_id' => (int)$data['type_client_id'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE Client
            SET
                nom = :nom,
                prenom = :prenom,
                email = :email,
                telephone = :telephone,
                adresse = :adresse,
                type_client_id = :type_client_id,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'] !== '' ? $data['prenom'] : null,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            ':adresse' => $data['adresse'] !== '' ? $data['adresse'] : null,
            ':type_client_id' => (int)$data['type_client_id'],
        ]);
    }

    public function softDelete(int $id): bool
    {
        $sql = "
            UPDATE Client
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    private function buildFilterClause(string $search, ?int $typeId): array
    {
        $conditions = ["c.deleted_at IS NULL"];
        $params = [];

        if ($search !== '') {
            $conditions[] = "(c.nom LIKE :search OR c.prenom LIKE :search OR c.email LIKE :search OR c.telephone LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($typeId !== null && $typeId > 0) {
            $conditions[] = "c.type_client_id = :type_id";
            $params[':type_id'] = $typeId;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function hardDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM Client WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}