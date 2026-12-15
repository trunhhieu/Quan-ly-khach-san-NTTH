<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/account-contact.php';
header('Content-Type: application/json; charset=UTF-8');

function profileReply(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    profileReply(405, ['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}
if (empty($_SESSION['user_id'])) {
    profileReply(401, ['success' => false, 'message' => 'Vui lòng đăng nhập để thay đổi thông tin.']);
}
if (!accountFormTokenIsValid()) {
    profileReply(403, ['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
}

$field = accountInput($_POST, 'field');
$value = accountInput($_POST, 'value');
$columns = ['displayname' => 'DisplayName', 'email' => 'Email', 'phone' => 'Phone'];
if (!isset($columns[$field])) {
    profileReply(422, ['success' => false, 'message' => 'Thông tin cần thay đổi không hợp lệ.']);
}
if ($field === 'displayname' && (!preg_match('/\A.{1,100}\z/us', $value) || preg_match('/[\x00-\x1F\x7F]/', $value))) {
    profileReply(422, ['success' => false, 'message' => 'Tên người dùng phải có từ 1 đến 100 ký tự và không chứa ký tự điều khiển.']);
}
if ($field === 'email' && (strlen($value) > 254 || !filter_var($value, FILTER_VALIDATE_EMAIL))) {
    profileReply(422, ['success' => false, 'message' => 'Vui lòng nhập email hợp lệ.']);
}
if ($field === 'phone' && !accountPhoneIsValid($value)) {
    profileReply(422, ['success' => false, 'message' => 'Vui lòng nhập số điện thoại hợp lệ (7–15 chữ số).']);
}

try {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
    $query = $pdo->prepare('SELECT Id, Email, DisplayName, Username FROM users WHERE Id = ?');
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        profileReply(401, ['success' => false, 'message' => 'Tài khoản không còn tồn tại. Vui lòng đăng nhập lại.']);
    }
    if ($field === 'email') {
        require_once dirname(__DIR__, 2) . '/app/Legacy/Services/EmailChangeVerification.php';
        $action = accountInput($_POST, 'action');
        if (!in_array($action, ['send-email-otp', 'verify-email-otp'], true)) {
            profileReply(422, ['success' => false, 'message' => 'Vui lòng xác thực email mới bằng mã OTP.']);
        }
        if (strcasecmp($value, $user['Email']) === 0) {
            profileReply(422, ['success' => false, 'message' => 'Vui lòng nhập email mới khác với email hiện tại.']);
        }
        $query = $pdo->prepare('SELECT Id FROM users WHERE Email = ? AND Id <> ? LIMIT 1');
        $query->execute([$value, $_SESSION['user_id']]);
        if ($query->fetchColumn()) {
            profileReply(409, ['success' => false, 'message' => 'Email này đã được sử dụng bởi tài khoản khác.']);
        }
        if ($action === 'send-email-otp') {
            $retryAfter = 60 - (time() - (int) ($_SESSION['email_change_last_sent'] ?? 0));
            if ($retryAfter > 0) {
                profileReply(429, ['success' => false, 'message' => 'Vui lòng chờ trước khi gửi lại mã.', 'retry_after' => $retryAfter]);
            }
            require_once dirname(__DIR__, 2) . '/app/Legacy/Services/EmailService.php';
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $mailer = new EmailService();
            if (!$mailer->sendOtpEmail($value, (string) ($user['DisplayName'] ?: $user['Username']), $otp, true)) {
                profileReply(502, ['success' => false, 'message' => 'Không thể gửi mã xác thực. Vui lòng thử lại.']);
            }
            EmailChangeVerification::issue((int) $user['Id'], $value, $user['Email'], $otp);
            $_SESSION['email_change_last_sent'] = time();
            profileReply(200, ['success' => true, 'requires_otp' => true, 'retry_after' => 60,
                'message' => 'Mã xác thực đã được gửi đến email mới. Mã có hiệu lực trong 10 phút.']);
        }
        if (!EmailChangeVerification::verify((int) $user['Id'], $value, $user['Email'], accountInput($_POST, 'otp'))) {
            profileReply(422, ['success' => false, 'message' => 'Mã xác thực không đúng, đã hết hạn hoặc đã nhập sai 5 lần. Vui lòng kiểm tra hoặc gửi lại mã.']);
        }
        // Check the original email as well so another session cannot overwrite a newer change.
        $query = $pdo->prepare('UPDATE users SET Email = ?, EmailVerified = TRUE WHERE Id = ? AND Email = ?');
        $query->execute([$value, $user['Id'], $user['Email']]);
        if ($query->rowCount() !== 1) {
            profileReply(409, ['success' => false, 'message' => 'Thông tin tài khoản đã thay đổi. Vui lòng tải lại trang.']);
        }
        unset($_SESSION['email_change_pending']);
        $_SESSION['email'] = $value;
        profileReply(200, ['success' => true, 'field' => 'email', 'value' => $value]);
    }
    // Column names come only from the allowlist above.
    $query = $pdo->prepare('UPDATE users SET `' . $columns[$field] . '` = ? WHERE Id = ?');
    $query->execute([$value, $_SESSION['user_id']]);
    profileReply(200, ['success' => true, 'field' => $field, 'value' => $value]);
} catch (Throwable $error) {
    error_log('Profile update failed: ' . $error->getMessage());
    $duplicateEmail = $field === 'email' && $error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062;
    profileReply($duplicateEmail ? 409 : 500, [
        'success' => false,
        'message' => $duplicateEmail ? 'Email này đã được sử dụng bởi tài khoản khác.' : 'Chưa thể lưu thông tin. Vui lòng thử lại.'
    ]);
}
