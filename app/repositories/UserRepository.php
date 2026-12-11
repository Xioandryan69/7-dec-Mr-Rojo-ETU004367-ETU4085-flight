<?php
class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.password_hash,
                u.telephone,
                u.role_id,
                u.actif,
                r.libelle AS role_libelle
            FROM Users u
            INNER JOIN Role r ON r.id = u.role_id
            WHERE LOWER(u.email) = LOWER(:email)
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists($email): bool
    {
        return $this->findByEmail((string)$email) !== null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, nom, prenom, email, password_hash, telephone, role_id, actif
            FROM Users
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT 1
            FROM Users
            WHERE LOWER(email) = LOWER(:email) AND id != :id
            LIMIT 1
        ");
        $stmt->execute([':email' => $email, ':id' => $userId]);
        return (bool)$stmt->fetchColumn();
    }

    public function updateProfile(int $id, string $nom, string $prenom, string $email): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE Users
            SET nom = :nom, prenom = :prenom, email = :email, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        return $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':id' => $id,
        ]);
    }

    public function updatePasswordHash(int $id, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE Users
            SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        return $stmt->execute([':password_hash' => $passwordHash, ':id' => $id]);
    }

    public function create($nom, $prenom, $email, $hash, $telephone, int $roleId = 2): int
    {
        $sql = "
            INSERT INTO Users (nom, prenom, email, password_hash, telephone, role_id, actif)
            VALUES (:nom, :prenom, :email, :password_hash, :telephone, :role_id, 1)
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nom' => (string)$nom,
            ':prenom' => (string)$prenom,
            ':email' => (string)$email,
            ':password_hash' => (string)$hash,
            ':telephone' => (string)$telephone,
            ':role_id' => $roleId,
        ]);
        return (int)$this->pdo->lastInsertId();
    }
}