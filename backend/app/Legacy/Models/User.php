<?php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM Users WHERE Email = :email LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "email" => $email
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM Users WHERE Username = :username LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "username" => $username
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash,
        string $phone
    ): int {
        $sql = "
            INSERT INTO Users
            (Username, Email, PasswordHash, Phone)
            VALUES
            (:username, :email, :passwordHash, :phone)
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "username" => $username,
            "email" => $email,
            "passwordHash" => $passwordHash,
            "phone" => $phone
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function verifyEmail(int $userId): void
    {
        $sql = "
            UPDATE Users
            SET
                EmailVerified = TRUE,
                VerificationExpiresAt = NULL
            WHERE Id = :userId
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "userId" => $userId
        ]);
    }

    public function findById(int $userId): ?array
    {
        $sql = "
            SELECT *
            FROM Users
            WHERE Id = :userId
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "userId" => $userId
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function checkPassword(
        string $password,
        string $passwordHash
    ): bool {
        return password_verify(
            $password,
            $passwordHash
        );
    }
}
