<?php

class OrderStatusHistoryModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
    }

    public function insert(int $orderId, string $oldStatus, string $newStatus, int $changedBy): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by)
             VALUES (:order_id, :old_status, :new_status, :changed_by)'
        );

        return $stmt->execute([
            ':order_id' => $orderId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':changed_by' => $changedBy,
        ]);
    }

    public function getHistoryByOrderId(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.id,
                    h.order_id,
                    h.old_status,
                    h.new_status,
                    h.changed_by,
                    u.email AS changed_by_email,
                    u.nom AS changed_by_nom,
                    u.prenom AS changed_by_prenom,
                    h.created_at
             FROM order_status_history h
             LEFT JOIN Users u ON u.id = h.changed_by
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}