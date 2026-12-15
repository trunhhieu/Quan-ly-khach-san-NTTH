<?php

class PasswordChangeService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function change(int $userId, string $currentPassword, string $newPassword): void
    {
        // Do not trim passwords: spaces can be part of the user's password.
        if ($currentPassword === '' || $newPassword === '') {
            throw new InvalidArgumentException('Vui lòng nhập mật khẩu cũ và mật khẩu mới.');
        }
        if (strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
            throw new InvalidArgumentException('Mật khẩu mới tối đa 72 byte và không được chứa ký tự rỗng.');
        }
        $query = $this->pdo->prepare('SELECT PasswordHash FROM users WHERE Id = ?');
        $query->execute([$userId]);
        $hash = $query->fetchColumn();
        if (!is_string($hash) || !password_verify($currentPassword, $hash)) {
            throw new InvalidArgumentException('Mật khẩu cũ không chính xác.');
        }
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $query = $this->pdo->prepare('UPDATE users SET PasswordHash = ? WHERE Id = ? AND PasswordHash = ?');
        $query->execute([$newHash, $userId, $hash]);
        if ($query->rowCount() !== 1) {
            throw new RuntimeException('Password changed concurrently or user no longer exists.');
        }
    }
}
