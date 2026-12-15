<?php

require_once __DIR__ . '/account-contact.php';

// Handle uploads before the page sends any HTML.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');

    $reply = static function (int $status, string $message, ?string $avatar = null): void {
        http_response_code($status);
        echo json_encode(['success' => $status === 200, 'message' => $message, 'avatar' => $avatar], JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (empty($_SESSION['user_id'])) {
        $reply(401, 'Vui lòng đăng nhập để thay đổi ảnh đại diện.');
    }
    if (!accountFormTokenIsValid()) {
        $reply(403, 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
    }

    $file = $_FILES['avatar'] ?? null;
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        $reply(422, 'Vui lòng chọn một ảnh.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $reply(422, 'Không thể tải ảnh lên. Vui lòng chọn ảnh tối đa 5 MB.');
    }
    if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
        $reply(422, 'Vui lòng chọn ảnh tối đa 5 MB.');
    }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = @getimagesize($file['tmp_name']);
    if (!isset($types[$mime]) || !$image || ($image['mime'] ?? '') !== $mime
        || $image[0] > 10000 || $image[1] > 10000) {
        $reply(422, 'Vui lòng chọn ảnh JPG, PNG hoặc WebP có kích thước tối đa 10000 × 10000 pixel.');
    }

    $destination = null;
    try {
        require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
        $query = $pdo->prepare('SELECT Id FROM users WHERE Id = ?');
        $query->execute([$_SESSION['user_id']]);
        if (!$query->fetchColumn()) {
            $reply(401, 'Tài khoản không còn tồn tại. Vui lòng đăng nhập lại.');
        }

        $directory = dirname(__DIR__, 3) . '/frontend/assets/images/avatars';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create avatar directory.');
        }
        $avatar = 'assets/images/avatars/' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
        $destination = dirname(__DIR__, 3) . '/frontend/' . $avatar;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Cannot save avatar.');
        }
        $query = $pdo->prepare('UPDATE users SET AvatarPath = ? WHERE Id = ?');
        $query->execute([$avatar, $_SESSION['user_id']]);
        $reply(200, 'Đã thay đổi ảnh đại diện.', $avatar);
    } catch (Throwable $error) {
        if ($destination !== null && is_file($destination)) {
            unlink($destination);
        }
        error_log('Avatar upload failed: ' . $error->getMessage());
        $reply(500, 'Chưa thể lưu ảnh đại diện. Vui lòng thử lại.');
    }
}
