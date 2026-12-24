<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once __DIR__ . '/../includes/account-contact.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingAvailability.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingReviewService.php';
BookingAvailability::expirePending($pdo);
BookingReviewService::ensureSchema($pdo);

$user = accountContactUser($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$user || !accountFormTokenIsValid()) {
            throw new DomainException('Vui lòng đăng nhập và tải lại trang trước khi hủy đơn.');
        }
        $cancelId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (accountInput($_POST, 'action') !== 'cancel-booking' || !$cancelId) {
            throw new DomainException('Yêu cầu hủy đặt phòng không hợp lệ.');
        }
        require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingCancellation.php';
        BookingCancellation::cancel($pdo, (int) $user['Id'], (int) $cancelId);
        $_SESSION['booking_cancel_result'] = ['success' => true, 'message' => 'Đã hủy đơn đặt phòng #' . $cancelId . '.'];
    } catch (DomainException $error) {
        $_SESSION['booking_cancel_result'] = ['success' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        error_log('Booking cancellation failed: ' . $error->getMessage());
        $_SESSION['booking_cancel_result'] = ['success' => false, 'message' => 'Chưa thể hủy đặt phòng. Vui lòng thử lại.'];
    }
    header('Location: my-bookings.html', true, 303);
    exit;
}
$cancelResult = $_SESSION['booking_cancel_result'] ?? null;
unset($_SESSION['booking_cancel_result']);
$bookings = [];
if ($user) {
    $query = $pdo->prepare(
        'SELECT b.Id, b.BookedAt, b.CheckInDate, b.CheckOutDate, b.ContactEmail, b.ContactPhone,
                b.BookingStatus, b.PaymentStatus, b.TotalAmount, r.RoomNumber, r.Address,
                DATE_ADD(b.BookedAt, INTERVAL 1 HOUR) AS ConfirmationDeadline,
                o.ConfirmedBy, o.ConfirmedAt, o.CheckedInBy, o.CheckedInAt, o.CheckedOutBy, o.CheckedOutAt,
                o.PaymentConfirmedBy, o.PaymentConfirmedAt, review.Id AS ReviewId
         FROM bookings b JOIN rooms r ON r.Id = b.RoomId
         LEFT JOIN staff_booking_operations o ON o.BookingId = b.Id
         LEFT JOIN booking_review_links review_link ON review_link.BookingId = b.Id
         LEFT JOIN reviews review ON review.Id = review_link.ReviewId
         WHERE b.UserId = ?
         ORDER BY b.BookedAt DESC, b.Id DESC'
    );
    $query->execute([$user['Id']]);
    $bookings = $query->fetchAll(PDO::FETCH_ASSOC);
}
$newBookingId = $_SESSION['new_booking_id'] ?? null;
unset($_SESSION['new_booking_id']);

$bookingLabels = ['Pending' => 'Chờ xác nhận', 'Confirmed' => 'Đã xác nhận', 'Cancelled' => 'Đã hủy'];
$paymentLabels = ['Unpaid' => 'Chưa thanh toán', 'Paid' => 'Đã thanh toán'];
$pageTitle = 'Lịch sử đặt phòng';
require __DIR__ . '/../includes/account-page-start.php';
?>
<main class="account-page">
    <?php if ($cancelResult): ?>
        <p class="account-message<?= $cancelResult['success'] ? '' : ' account-error' ?>" role="status"><?= accountEscape($cancelResult['message']) ?></p>
    <?php endif; ?>
    <h1>Lịch sử đặt phòng</h1>
    <?php if (!$user): ?>
        <section class="account-card">
            <p>Đăng nhập để xem đơn đặt phòng của bạn.</p>
            <button type="button" class="account-button" data-account-login>Đăng nhập</button>
        </section>
    <?php elseif (!$bookings): ?>
        <p>Bạn chưa có đơn đặt phòng.</p>
        <a class="account-back" href="rooms.php">Tìm phòng</a>
    <?php else: ?>
        <?php if ($newBookingId): ?>
            <p class="account-message" role="status">Đã gửi yêu cầu đặt phòng #<?= (int) $newBookingId ?>.</p>
        <?php endif; ?>
        <div class="account-bookings">
            <?php foreach ($bookings as $booking): ?>
                <?php
                    $canReview = BookingReviewService::eligible($booking);
                    if ($booking['BookingStatus'] === 'Confirmed' && $booking['CheckedOutAt']) {
                        $booking['BookingStatus'] = 'Completed';
                    } elseif ($booking['BookingStatus'] === 'Confirmed' && $booking['CheckedInAt']) {
                        $booking['BookingStatus'] = 'InHouse';
                    }
                    $bookingLabels['Completed'] = 'Đã hoàn tất';
                    $bookingLabels['InHouse'] = 'Đang lưu trú';
                ?>
                <article class="account-card">
                    <?php if ($booking['BookingStatus'] === 'Pending'): ?>
                        <p class="account-note">Đơn đang giữ phòng, chờ nhân viên xác nhận. Nếu chưa được xác nhận trước <?= accountEscape((new DateTimeImmutable($booking['ConfirmationDeadline']))->format('H:i d/m/Y')) ?>, đơn sẽ tự động bị xóa và phòng được mở đặt lại.</p>
                    <?php endif; ?>
                    <h2>Phòng <?= accountEscape($booking['RoomNumber']) ?> · Đơn #<?= (int) $booking['Id'] ?></h2>
                    <dl class="account-summary">
                        <dt>Địa điểm phòng</dt><dd><?= accountEscape(trim((string) ($booking['Address'] ?? '')) ?: 'Chưa cập nhật') ?></dd>
                        <dt>Đặt lúc</dt><dd><?= (new DateTimeImmutable($booking['BookedAt']))->format('H:i d/m/Y') ?></dd>
                        <dt>Nhận phòng</dt><dd><?= (new DateTimeImmutable($booking['CheckInDate']))->format('d/m/Y') ?></dd>
                        <dt>Trả phòng</dt><dd><?= (new DateTimeImmutable($booking['CheckOutDate']))->format('d/m/Y') ?></dd>
                        <dt>Trạng thái đặt phòng</dt><dd><?= accountEscape($bookingLabels[$booking['BookingStatus']] ?? $booking['BookingStatus']) ?></dd>
                        <dt>Thanh toán</dt><dd><?= accountEscape($paymentLabels[$booking['PaymentStatus']] ?? $booking['PaymentStatus']) ?></dd>
                        <dt>Email liên hệ</dt><dd><?= accountEscape($booking['ContactEmail'] ?? '—') ?></dd>
                        <dt>Số điện thoại liên hệ</dt><dd><?= accountEscape($booking['ContactPhone'] ?? '—') ?></dd>
                        <?php if ($booking['TotalAmount'] !== null): ?>
                            <dt>Tổng tiền</dt><dd><?= number_format((float) $booking['TotalAmount'], 0, ',', '.') ?>đ</dd>
                        <?php endif; ?>
                    </dl>
                    <?php if ($booking['BookingStatus'] !== 'Cancelled'): ?>
                        <a class="account-button" href="bookings/<?= (int) $booking['Id'] ?>/invoice" style="text-decoration:none;display:inline-flex;align-items:center;margin-right:8px;"><?= $booking['PaymentStatus'] === 'Paid' ? 'Xem hoá đơn / In PDF' : 'Hoá đơn &amp; VietQR' ?></a>
                    <?php endif; ?>
                    <?php if ($canReview): ?>
                        <button type="button" class="account-button" data-booking-review="<?= (int) $booking['Id'] ?>" data-review-room="<?= accountEscape($booking['RoomNumber']) ?>"><?= $booking['ReviewId'] ? 'Xem lại đánh giá' : 'Đánh giá' ?></button>
                    <?php endif; ?>
                    <?php if (in_array($booking['BookingStatus'], ['Pending', 'Confirmed'], true)): ?>
                        <button type="button" class="account-button account-button-danger" data-cancel-booking="<?= (int) $booking['Id'] ?>" data-room-number="<?= accountEscape($booking['RoomNumber']) ?>">Hủy đặt phòng</button>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php if ($user): ?>
    <dialog id="bookingReviewDialog" class="profile-edit-dialog booking-review-dialog" aria-labelledby="bookingReviewTitle">
        <div class="profile-edit-heading">
            <h2 id="bookingReviewTitle">Đánh giá phòng</h2>
            <button type="button" id="bookingReviewClose" class="profile-edit-close" aria-label="Đóng">&times;</button>
        </div>
        <form id="bookingReviewForm" class="account-form" action="routes/booking-review.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
            <input type="hidden" name="booking_id" id="bookingReviewId">
            <fieldset class="booking-review-stars">
                <legend>Số sao bạn muốn đánh giá</legend>
                <div class="booking-star-options">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                        <label><input type="radio" name="rating" value="<?= $star ?>" required><span aria-hidden="true">★</span><span class="booking-star-label"><?= $star ?> sao</span></label>
                    <?php endfor; ?>
                </div>
                <p id="bookingRatingLabel" aria-live="polite">Chưa chọn số sao</p>
            </fieldset>
            <label for="bookingReviewComment">Đánh giá của bạn</label>
            <textarea id="bookingReviewComment" name="comment" rows="5" maxlength="2000" placeholder="Chia sẻ trải nghiệm lưu trú của bạn…" required></textarea>
            <p id="bookingReviewError" class="profile-edit-error" role="alert"></p>
            <div id="bookingReviewDeletePrompt" class="booking-review-delete-prompt" hidden>
                <p>Bạn có chắc muốn xóa đánh giá này?</p>
                <button type="button" class="account-button account-button-secondary" id="bookingReviewKeep">Giữ lại</button>
                <button type="button" class="account-button account-button-danger" id="bookingReviewConfirmDelete">Xác nhận xóa</button>
            </div>
            <div class="booking-review-actions">
                <button type="button" class="account-button account-button-danger" id="bookingReviewDelete" hidden>Xóa đánh giá</button>
                <button type="submit" class="account-button" id="bookingReviewSave">Gửi đánh giá</button>
            </div>
        </form>
    </dialog>
    <script src="assets/js/booking-review.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/booking-review.js') ?>"></script>
    <dialog id="cancelBookingDialog" class="profile-edit-dialog" aria-labelledby="cancelBookingTitle">
        <div class="profile-edit-heading">
            <h2 id="cancelBookingTitle">Hủy đặt phòng</h2>
            <button type="button" class="profile-edit-close" id="cancelBookingClose" aria-label="Đóng">&times;</button>
        </div>
        <p id="cancelBookingDescription"></p>
        <form id="cancelBookingForm" method="post" action="my-bookings.php" aria-describedby="cancelBookingDescription">
            <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
            <input type="hidden" name="action" value="cancel-booking">
            <input type="hidden" name="booking_id" id="cancelBookingId">
            <div class="booking-cancel-actions">
                <button type="button" class="account-button account-button-secondary" id="cancelBookingBack">Quay lại</button>
                <button type="submit" class="account-button account-button-danger" id="cancelBookingConfirm">Xác nhận hủy</button>
            </div>
        </form>
    </dialog>
    <script src="assets/js/booking-cancel.js"></script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/account-page-end.php'; ?>
