<?php

class UserModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT u.*, r.libelle AS role_libelle
            FROM Users u
            INNER JOIN Role r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT u.*, r.libelle AS role_libelle
            FROM Users u
            INNER JOIN Role r ON r.id = u.role_id
            WHERE LOWER(u.email) = LOWER(:email)
            LIMIT 1
        ");
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        return $stmt->execute([
            ':password_hash' => $passwordHash,
            ':id' => $userId,
        ]);
    }

    public function setPendingEmail(int $userId, string $newEmail): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Users SET pending_email = :pending_email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        return $stmt->execute([
            ':pending_email' => trim($newEmail),
            ':id' => $userId,
        ]);
    }

    public function markEmailAsVerified(int $userId): bool
    {
        $user = $this->findById($userId);
        if (!$user) {
            return false;
        }

        $newEmail = !empty($user['pending_email']) ? $user['pending_email'] : $user['email'];

        $stmt = $this->pdo->prepare(
            'UPDATE Users
             SET email = :email,
                 pending_email = NULL,
                 email_verified_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        return $stmt->execute([
            ':email' => $newEmail,
            ':id' => $userId,
        ]);
    }
}