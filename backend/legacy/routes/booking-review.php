<?php

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/account-contact.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    if (empty($_SESSION['user_id'])) throw new DomainException('Vui lòng đăng nhập bằng tài khoản khách hàng.', 401);
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        throw new DomainException('Phương thức không được hỗ trợ.', 405);
    }
    if ($method === 'POST' && !accountFormTokenIsValid()) throw new DomainException('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.', 403);
    $source = $method === 'POST' ? $_POST : $_GET;
    $id = filter_var($source['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) throw new DomainException('Mã đơn đặt phòng không hợp lệ.', 422);
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
    require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingOperations.php';
    require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingReviewService.php';
    BookingOperations::ensureSchema($pdo);
    BookingReviewService::ensureSchema($pdo);
    $service = new BookingReviewService($pdo);
    $userId = (int) $_SESSION['user_id'];
    $review = null;
    if ($method === 'GET') $review = $service->read($userId, $id);
    elseif (accountInput($_POST, 'action') === 'save') $review = $service->save($userId, $id, $_POST['rating'] ?? null, $_POST['comment'] ?? null);
    elseif (accountInput($_POST, 'action') === 'delete') $service->delete($userId, $id);
    else throw new DomainException('Thao tác không hợp lệ.', 422);
    echo json_encode(['success' => true, 'review' => $review], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (DomainException $error) {
    http_response_code($error->getCode() ?: 422);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Booking review: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Chưa thể xử lý đánh giá. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
}
