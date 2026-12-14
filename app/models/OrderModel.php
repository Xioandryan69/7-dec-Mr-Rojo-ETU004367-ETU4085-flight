<?php

class OrderModel
{
    private const STATUSES = ['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'];

    private const TRANSITIONS = [
        'EN_COURS' => ['VALIDEE', 'ANNULEE'],
        'VALIDEE' => ['LIVREE', 'ANNULEE'],
        'LIVREE' => [],
        'ANNULEE' => [],
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
    }

    public function findById(int $orderId, ?int $ownerUserId = null): ?array
    {
        if ($orderId < 1 || ($ownerUserId !== null && $ownerUserId < 1)) {
            throw new InvalidArgumentException('Les identifiants doivent être positifs.');
        }

        $sql = "
            SELECT o.*,
                   c.nom AS client_nom,
                   c.prenom AS client_prenom,
                   u.nom AS user_nom,
                   u.prenom AS user_prenom
            FROM Commande o
            INNER JOIN Client c ON c.id = o.client_id
            LEFT JOIN Users u ON u.id = o.user_id
            WHERE o.id = :id AND o.deleted_at IS NULL
        ";
        $params = [':id' => $orderId];

        if ($ownerUserId !== null) {
            $sql .= ' AND o.user_id = :user_id';
            $params[':user_id'] = $ownerUserId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public function updateStatusWithHistory(
        int $orderId,
        string $oldStatus,
        string $newStatus,
        int $userId
    ): bool {
        if ($orderId < 1 || $userId < 1) {
            throw new InvalidArgumentException('Les identifiants doivent être positifs.');
        }
        if (!in_array($oldStatus, self::STATUSES, true) || !in_array($newStatus, self::STATUSES, true)) {
            throw new InvalidArgumentException('Statut de commande invalide.');
        }
        if (!in_array($newStatus, self::TRANSITIONS[$oldStatus], true)) {
            throw new DomainException("Transition interdite de '{$oldStatus}' vers '{$newStatus}'.");
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        $savepoint = 'order_status_update';
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        } else {
            $this->pdo->exec("SAVEPOINT {$savepoint}");
        }

        try {
            $update = $this->pdo->prepare("
                UPDATE Commande
                SET statut = :new_status
                WHERE id = :id
                  AND statut = :old_status
                  AND deleted_at IS NULL
            ");
            $update->execute([
                ':new_status' => $newStatus,
                ':id' => $orderId,
                ':old_status' => $oldStatus,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Commande introuvable ou statut déjà modifié.');
            }

            $history = $this->pdo->prepare("
                INSERT INTO order_status_history (order_id, old_status, new_status, changed_by)
                VALUES (:order_id, :old_status, :new_status, :changed_by)
            ");
            $history->execute([
                ':order_id' => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $newStatus,
                ':changed_by' => $userId,
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            } else {
                $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
            }
            return true;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
                $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
            }
            throw $e;
        }
    }
}
