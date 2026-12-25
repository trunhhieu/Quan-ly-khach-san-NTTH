<?php

if (session_status() === PHP_SESSION_NONE) session_start();
$token = $_POST['csrf_token'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token)
    || !isset($_SESSION['employee_csrf']) || !hash_equals($_SESSION['employee_csrf'], $token)) {
    http_response_code(403);
    exit('Yêu cầu đăng xuất không hợp lệ. Vui lòng tải lại trang.');
}
$_SESSION = [];
session_regenerate_id(true);
header('Location: ../staff/login', true, 303);
exit;
