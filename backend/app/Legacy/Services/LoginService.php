<?php

require_once __DIR__ . '/../Models/Employee.php';
require_once __DIR__ . '/../Models/User.php';

class LoginService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function authenticate(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            throw new DomainException('Vui lòng nhập tên đăng nhập và mật khẩu.', 400);
        }
        // Match credentials, not merely a shared username, before deciding the account type.
        $employee = (new Employee($this->pdo))->findByUsername($username);
        if ($employee && password_verify($password, (string) $employee['PasswordHash'])) {
            if (!Employee::isActive($employee)) {
                throw new DomainException('Tài khoản nhân viên hiện không hoạt động.', 403);
            }
            return [
                'account_type' => 'employee',
                'employee' => Employee::publicIdentity($employee),
                'redirect' => Employee::isAdmin($employee) ? 'admin/dashboard.html' : 'staff/dashboard.html',
            ];
        }
        $user = (new User($this->pdo))->findByUsername($username);
        if (!$user || !password_verify($password, (string) $user['PasswordHash'])) {
            throw new DomainException('Tên đăng nhập hoặc mật khẩu không chính xác.', 401);
        }
        if (!$user['EmailVerified']) {
            throw new DomainException('Tài khoản chưa xác minh email.', 403);
        }
        return ['account_type' => 'customer', 'user' => [
            'id' => (int) $user['Id'], 'username' => $user['Username'], 'email' => $user['Email'],
        ]];
    }

    public static function establishSession(array $identity): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        session_regenerate_id(true);
        // A browser session has exactly one account type; discard previous permissions and form tokens.
        $_SESSION = [];
        if ($identity['account_type'] === 'employee') {
            $_SESSION['employee_id'] = $identity['employee']['id'];
            $_SESSION['employee_username'] = $identity['employee']['username'];
            $_SESSION['employee_csrf'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['user_id'] = $identity['user']['id'];
            $_SESSION['username'] = $identity['user']['username'];
            $_SESSION['email'] = $identity['user']['email'];
        }
    }
}
