<?php

class TokenModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
    }

    public function createToken(int $userId, string $tokenHash, string $type, string $expiresAt): bool
    {
        // Only the newest link of a given type remains usable for this account.
        $this->pdo->beginTransaction();
        try {
            $invalidate = $this->pdo->prepare(
                'UPDATE user_tokens SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = :user_id AND type = :type AND used_at IS NULL'
            );
            $invalidate->execute([':user_id' => $userId, ':type' => $type]);

            $insert = $this->pdo->prepare(
                'INSERT INTO user_tokens (user_id, token_hash, type, expires_at)
                 VALUES (:user_id, :token_hash, :type, :expires_at)'
            );
            $insert->execute([
                ':user_id' => $userId,
                ':token_hash' => $tokenHash,
                ':type' => $type,
                ':expires_at' => $expiresAt,
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findValidToken(string $tokenHash, string $type): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM user_tokens
             WHERE token_hash = :token_hash
               AND type = :type
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => $tokenHash,
            ':type' => $type,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function markAsUsed(int $tokenId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE id = :id AND used_at IS NULL'
        );

        return $stmt->execute([':id' => $tokenId]);
    }

    public function countRecentRequests(int $userId, string $type, int $minutes = 15): int
    {
        $modifier = sprintf('-%d minutes', max(1, $minutes));
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total
             FROM user_tokens
             WHERE user_id = :user_id
               AND type = :type
               AND created_at >= datetime(\'now\', :modifier)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':type' => $type,
            ':modifier' => $modifier,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
