<?php

function accountContactUser(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $query = $pdo->prepare('SELECT Id, Username, Email, Phone FROM users WHERE Id = ?');
    $query->execute([$_SESSION['user_id']]);

    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function accountFormToken(): string
{
    return $_SESSION['account_form_token'] ??= bin2hex(random_bytes(32));
}

function accountFormTokenIsValid(): bool
{
    $token = $_POST['csrf_token'] ?? null;

    return isset($_SESSION['account_form_token'])
        && is_string($token)
        && hash_equals($_SESSION['account_form_token'], $token);
}

function accountInput(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function accountPhoneIsValid(string $phone): bool
{
    $digits = preg_replace('/[^0-9]/', '', $phone);

    return strlen($phone) <= 32
        && preg_match('/^\+?[0-9(). -]+$/D', $phone) === 1
        && strlen($digits) >= 7
        && strlen($digits) <= 15;
}

function accountEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
