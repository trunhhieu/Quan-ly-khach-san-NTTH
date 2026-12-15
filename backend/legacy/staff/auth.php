<?php

if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store, private');
if (empty($_SESSION['employee_id'])) {
    if (!empty($staffApi)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập bằng tài khoản nhân viên.', 'login_required' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: ../home.php?staff_login=1', true, 302);
    exit;
}
require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Models/Employee.php';
$staffEmployee = (new Employee($pdo))->findById((int) $_SESSION['employee_id']);
if (!$staffEmployee || !Employee::isActive($staffEmployee)) {
    $_SESSION = [];
    session_regenerate_id(true);
    if (!empty($staffApi)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'Phiên nhân viên đã hết hạn hoặc tài khoản ngừng hoạt động.', 'login_required' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: ../home.php?staff_login=1', true, 302);
    exit;
}
$staffIdentity = Employee::publicIdentity($staffEmployee);
$_SESSION['employee_csrf'] ??= bin2hex(random_bytes(32));
