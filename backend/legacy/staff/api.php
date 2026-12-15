<?php

$staffApi = true;
require __DIR__ . '/auth.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/StaffHotelService.php';
header('Content-Type: application/json; charset=UTF-8');

try {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        throw new DomainException('Phương thức không được hỗ trợ.', 405);
    }
    $input = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $token = is_array($input) ? ($input['csrf_token'] ?? null) : null;
        if (!is_string($token) || !hash_equals($_SESSION['employee_csrf'], $token)) throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.', 403);
    }
    BookingAvailability::expirePending($pdo);
    $service = new StaffHotelService($pdo, (int) $_SESSION['employee_id']);
    $id = null;
    $paymentEmailSent = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = is_string($input['action'] ?? null) ? $input['action'] : '';
        $targetId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($action !== 'create' && !$targetId) throw new DomainException('Mã đơn hoặc phòng không hợp lệ.', 422);
        $id = $service->mutate($action, (int) $targetId, $input,
            static function (string $email, int $bookingId, string $roomNumber, float $amount) use (&$paymentEmailSent): void {
                $paymentEmailSent = false;
                try {
                    require_once dirname(__DIR__, 2) . '/app/Legacy/Services/EmailService.php';
                    $paymentEmailSent = (new EmailService())->sendPaymentConfirmation(trim($email), $bookingId, $roomNumber, $amount);
                } catch (Throwable $error) {
                    error_log("Staff API: payment email failed for booking #{$bookingId}");
                }
            }
        );
    }
    echo json_encode([
        'success' => true,
        'data' => $service->data(),
        'csrf_token' => $_SESSION['employee_csrf'],
        'booking_id' => $id,
        'payment_email_sent' => $paymentEmailSent,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (DomainException $error) {
    http_response_code($error->getCode() >= 400 ? $error->getCode() : 422);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Staff API: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể xử lý dữ liệu khách sạn. Vui lòng kiểm tra cấu trúc CSDL và thử lại.'], JSON_UNESCAPED_UNICODE);
}
