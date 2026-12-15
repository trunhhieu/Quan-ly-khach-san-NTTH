<?php

class OtpService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function generateOtp(): string
    {
        return str_pad(
            (string) random_int(0, 999999),
            6,
            "0",
            STR_PAD_LEFT
        );
    }

    public function saveOtp(int $userId, string $otp): void
    {
        // Xóa OTP cũ của user
        $sql = "
            DELETE FROM EmailVerifications
            WHERE UserId = :userId
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "userId" => $userId
        ]);

        // OTP có hiệu lực 10 phút
        $sql = "
    INSERT INTO EmailVerifications
    (UserId, OTP, ExpiresAt)
    VALUES
    (:userId, :otp, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
";

$stmt = $this->pdo->prepare($sql);

$stmt->execute([
    "userId" => $userId,
    "otp" => $otp
]);
    }

    public function verifyOtp(int $userId, string $otp): bool
    {
        $sql = "
            SELECT *
            FROM EmailVerifications
            WHERE UserId = :userId
              AND OTP = :otp
              AND ExpiresAt > NOW()
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "userId" => $userId,
            "otp" => $otp
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function deleteOtp(int $userId): void
    {
        $sql = "
            DELETE FROM EmailVerifications
            WHERE UserId = :userId
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            "userId" => $userId
        ]);
    }
}