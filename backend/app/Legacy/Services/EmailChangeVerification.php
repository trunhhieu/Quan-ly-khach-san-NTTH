<?php

// Separate from registration OTPs: changing email must not verify registration.
class EmailChangeVerification
{
    public static function issue(int $userId, string $email, string $currentEmail, string $otp): void
    {
        $_SESSION['email_change_pending'] = [
            'user_id' => $userId,
            'email' => $email,
            'current_email' => $currentEmail,
            'hash' => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => time() + 600,
            'attempts' => 0,
        ];
    }

    public static function verify(int $userId, string $email, string $currentEmail, string $otp): bool
    {
        $pending = $_SESSION['email_change_pending'] ?? null;
        if (!$pending || $pending['user_id'] !== $userId || $pending['email'] !== $email
            || $pending['current_email'] !== $currentEmail || $pending['expires_at'] <= time()
            || $pending['attempts'] >= 5) {
            return false;
        }
        $_SESSION['email_change_pending']['attempts']++;
        return preg_match('/\A[0-9]{6}\z/', $otp) === 1 && password_verify($otp, $pending['hash']);
    }
}
