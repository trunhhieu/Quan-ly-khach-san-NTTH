<?php

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Controllers/AuthController.php';

$controller = new AuthController($pdo);
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        $controller->register();
        break;
    case 'verify-otp':
        $controller->verifyOtp();
        break;
    case 'resend-otp':
        $controller->resendOtp();
        break;
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
            break;
        }
        $controller->login();
        break;
    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'API không tồn tại.']);
        break;
}
