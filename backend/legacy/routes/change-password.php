<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/account-contact.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function passwordReply(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['success' => $status === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    passwordReply(405, 'Phương thức không được hỗ trợ.');
}
if (empty($_SESSION['user_id'])) {
    passwordReply(401, 'Vui lòng đăng nhập để thay đổi mật khẩu.');
}
if (!accountFormTokenIsValid()) {
    passwordReply(403, 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
}
$currentPassword = $_POST['current_password'] ?? null;
$newPassword = $_POST['new_password'] ?? null;
if (!is_string($currentPassword) || !is_string($newPassword)) {
    passwordReply(422, 'Vui lòng nhập mật khẩu cũ và mật khẩu mới.');
}

try {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
    require_once dirname(__DIR__, 2) . '/app/Legacy/Services/PasswordChangeService.php';
    (new PasswordChangeService($pdo))->change((int) $_SESSION['user_id'], $currentPassword, $newPassword);
    unset($_SESSION['email_change_pending']);
    session_regenerate_id(true);
    passwordReply(200, 'Đã thay đổi mật khẩu.');
} catch (InvalidArgumentException $error) {
    passwordReply(422, $error->getMessage());
} catch (Throwable $error) {
    error_log('Password update failed: ' . $error->getMessage());
    passwordReply(500, 'Chưa thể lưu mật khẩu. Vui lòng thử lại.');
}
