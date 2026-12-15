<?php

class Employee
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByUsername(string $username): ?array
    {
        try {
            $query = $this->pdo->prepare('SELECT * FROM employees WHERE Username = ? LIMIT 1');
            $query->execute([$username]);
            return $query->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $error) {
            // An installation without the employee table must retain customer login.
            if ($error->getCode() === '42S02' || ($error->errorInfo[1] ?? null) === 1146) {
                error_log('Employee login unavailable: employees table is missing.');
                return null;
            }
            throw $error;
        }
    }

    public function findById(int $id): ?array
    {
        $query = $this->pdo->prepare('SELECT * FROM employees WHERE Id = ? LIMIT 1');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function isActive(array $employee): bool
    {
        return ($employee['Status'] ?? '') === 'Active';
    }

    public static function isAdmin(array $employee): bool
    {
        return strcasecmp(trim((string) ($employee['Position'] ?? '')), 'Admin') === 0;
    }

    public static function publicIdentity(array $employee): array
    {
        $name = trim((string) ($employee['FullName'] ?? '')) ?: (string) $employee['Username'];
        $characters = preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: ['N'];
        $words = preg_split('/\s+/u', $name) ?: [$name];
        $lastWord = end($words);
        $lastCharacters = preg_split('//u', $lastWord, -1, PREG_SPLIT_NO_EMPTY) ?: $characters;
        return [
            'id' => (int) $employee['Id'],
            'username' => (string) $employee['Username'],
            'workAddress' => trim((string) ($employee['WorkAddress'] ?? '')),
            'name' => $name,
            'role' => (string) ($employee['Position'] ?? 'Nhân viên'),
            'initials' => $characters[0] . (count($words) > 1 ? $lastCharacters[0] : ''),
        ];
    }
}
