<?php

class AuditLogModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
    }

    public function insert(
        ?int $userId,
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $details = null,
        ?string $ipAddress = null
    ): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO AuditLog (user_id, action, target_type, target_id, details, ip_address)
             VALUES (:user_id, :action, :target_type, :target_id, :details, :ip_address)'
        );

        return $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':target_type' => $targetType,
            ':target_id' => $targetId,
            ':details' => $details,
            ':ip_address' => $ipAddress,
        ]);
    }

    private function buildWhereClause(array $filters, array &$params): string
    {
        $conditions = [];

        if (!empty($filters['action'])) {
            $conditions[] = 'a.action = :action';
            $params[':action'] = $filters['action'];
        }

        if (!empty($filters['user_id']) && ctype_digit((string) $filters['user_id'])) {
            $conditions[] = 'a.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = 'date(a.created_at) >= date(:date_from)';
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = 'date(a.created_at) <= date(:date_to)';
            $params[':date_to'] = $filters['date_to'];
        }

        return $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
    }

    public function countFiltered(array $filters): int
    {
        $params = [];
        $where = $this->buildWhereClause($filters, $params);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM AuditLog a {$where}");
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(array $filters, int $limit = 20, int $offset = 0): array
    {
        $params = [];
        $where = $this->buildWhereClause($filters, $params);

        $sql = "SELECT a.id,
                       a.user_id,
                       u.email AS user_email,
                       u.nom AS user_nom,
                       u.prenom AS user_prenom,
                       a.action,
                       a.target_type,
                       a.target_id,
                       a.details,
                       a.ip_address,
                       a.created_at
                FROM AuditLog a
                LEFT JOIN Users u ON u.id = a.user_id
                {$where}
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDistinctActions(): array
    {
        return $this->pdo->query("SELECT DISTINCT action FROM AuditLog ORDER BY action ASC")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getActors(): array
    {
        return $this->pdo->query("
            SELECT DISTINCT u.id, u.email, u.nom, u.prenom
            FROM Users u
            INNER JOIN AuditLog a ON a.user_id = u.id
            ORDER BY u.email ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
}