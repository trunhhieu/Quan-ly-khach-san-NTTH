<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once __DIR__ . '/../includes/account-contact.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingAvailability.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/ServicePricing.php';

$user = accountContactUser($pdo);
$roomId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$checkIn = accountInput($_GET, 'check_in');
$checkOut = accountInput($_GET, 'check_out');
$isTierBooking = array_key_exists('tier', $_GET) && is_string($_GET['tier']);
$tier = $isTierBooking ? trim($_GET['tier']) : '';
$returnParams = ($isTierBooking ? ['tier' => $tier] : ['id' => $roomId]) + [
    'check_in' => $checkIn,
    'check_out' => $checkOut,
];
foreach (['province', 'address', 'room_size', 'floor', 'balcony', 'discount', 'sort'] as $key) {
    $value = accountInput($_GET, $key);
    if ($value !== '') $returnParams[$key] = $value;
}
$roomUrl = $roomId || $isTierBooking ? 'room-detail.html?' . http_build_query($returnParams) : 'rooms.html';

$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$today = new DateTimeImmutable(BookingAvailability::earliestCheckIn(), $timezone);
$start = DateTimeImmutable::createFromFormat('!Y-m-d', str_replace("\0", '', $checkIn), $timezone);
$end = DateTimeImmutable::createFromFormat('!Y-m-d', str_replace("\0", '', $checkOut), $timezone);
$stayIsValid = $start && $end && $start->format('Y-m-d') === $checkIn
    && $end->format('Y-m-d') === $checkOut && $start >= $today && $end > $start;

$room = null;
$services = [];
$total = 0.0;
$nights = 0;
$error = '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$paymentMethod = accountInput($isPost ? $_POST : $_GET, 'payment_method');
$termsAccepted = accountInput($isPost ? $_POST : $_GET, 'terms_accepted') === '1';
$email = $isPost ? accountInput($_POST, 'contact_email') : (string) ($user['Email'] ?? '');
$phone = $isPost ? accountInput($_POST, 'contact_phone') : (string) ($user['Phone'] ?? '');
$bookingTransaction = $isPost && $user && accountFormTokenIsValid();

try {
    BookingAvailability::expirePending($pdo);
    if (!$roomId || !$stayIsValid) {
        throw new DomainException('Vui lòng chọn ngày nhận và trả phòng hợp lệ.');
    }

    if ($bookingTransaction) {
        $pdo->beginTransaction();
    }

    // Serialize confirmations for the same room before checking overlapping stays.
    $roomQuery = $pdo->prepare(
        'SELECT r.*, p.PricePerNight, p.DiscountPercent
         FROM rooms r LEFT JOIN roomprices p ON p.Address = r.Address AND p.RoomTier = r.RoomTier
         WHERE r.Id = ?' . ($bookingTransaction ? ' FOR UPDATE' : '')
    );
    $roomQuery->execute([$roomId]);
    $room = $roomQuery->fetch(PDO::FETCH_ASSOC);
    if (!$room || $room['Status'] !== 'Available' || $room['PricePerNight'] === null) {
        throw new DomainException('Phòng này hiện chưa thể đặt.');
    }
    if ($isTierBooking && trim((string) ($room['RoomTier'] ?? '')) !== $tier) {
        throw new DomainException('Phòng này không thuộc hạng đã chọn.');
    }

    // The room row is locked on POST, serializing all bookings for this room.
    if (BookingAvailability::hasConflict($pdo, (int) $roomId, $checkIn, $checkOut, (bool) $bookingTransaction)) {
        $room = null;
        throw new DomainException('Phòng đã được đặt trong khoảng ngày này. Vui lòng chọn ngày khác.');
    }

    $serviceIds = $_GET['selected_services'] ?? [];
    $guestCount = filter_var($_GET['service_guests'] ?? 1, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => $room['RoomType'] === 'Small' ? 2 : 4],
    ]);
    if (!is_array($serviceIds) || count($serviceIds) > 100 || !$guestCount) {
        throw new DomainException('Vui lòng kiểm tra lại dịch vụ bổ sung.');
    }
    $serviceIds = array_unique(array_map(static function ($id) {
        if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            throw new DomainException('Dịch vụ bổ sung không hợp lệ.');
        }
        return (int) $id;
    }, $serviceIds));
    if ($serviceIds) {
        $services = ServicePricing::forAddress($pdo, (string) $room['Address'], $serviceIds, $bookingTransaction);
        if (count($services) !== count($serviceIds)) {
            throw new DomainException('Một dịch vụ đã thay đổi. Vui lòng chọn lại ở trang chi tiết phòng.');
        }
    }

    $nights = (int) $start->diff($end)->days;
    $discount = max(0, min(100, (float) $room['DiscountPercent']));
    $roomTotal = max(0, (float) $room['PricePerNight']) * (1 - $discount / 100) * $nights;
    $serviceTotal = array_sum(array_column($services, 'Price')) * $guestCount * $nights;
    $total = round($roomTotal + $serviceTotal, 0);
    if ($total <= 0 || $total >= 1000000000000) {
        throw new DomainException('Chi phí lưu trú chưa hợp lệ.');
    }

    if ($isPost) {
        if (!$termsAccepted || $paymentMethod !== 'pay_at_hotel') {
            throw new DomainException('Vui lòng chọn phương thức thanh toán và đồng ý với điều khoản và dịch vụ.');
        }
        if (!$bookingTransaction) {
            throw new DomainException('Phiên xác nhận đã hết hạn. Vui lòng tải lại trang và thử lại.');
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Vui lòng nhập email liên hệ hợp lệ.');
        }
        if (!accountPhoneIsValid($phone)) {
            throw new DomainException('Vui lòng nhập số điện thoại liên hệ hợp lệ.');
        }
        if (accountInput($_POST, 'quoted_total') !== (string) $total) {
            throw new DomainException('Tổng tiền đã thay đổi. Vui lòng kiểm tra và xác nhận lại.');
        }

        $insert = $pdo->prepare(
            "INSERT INTO bookings (UserId, RoomId, ContactEmail, ContactPhone, CheckInDate, CheckOutDate, TotalAmount, BookingStatus, BookedAt)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())"
        );
        $insert->execute([$user['Id'], $roomId, $email, $phone, $checkIn, $checkOut, (string) $total]);
        $bookingId = (int) $pdo->lastInsertId();

        if ($services) {
            $addService = $pdo->prepare(
                'INSERT INTO bookingservices (BookingId, ServiceId, ServiceName, PricePerPersonPerNight, GuestCount)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($services as $service) {
                $addService->execute([$bookingId, $service['Id'], $service['ServiceName'], $service['Price'], $guestCount]);
            }
        }

        $pdo->commit();
        $_SESSION['new_booking_id'] = $bookingId;
        header('Location: my-bookings.html', true, 303);
        exit;
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    error_log('Không thể xử lý đặt phòng: ' . $exception->getMessage());
    $error = 'Chưa thể xử lý đơn đặt phòng. Vui lòng thử lại.';
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$pageTitle = 'Xác nhận đặt phòng';
require __DIR__ . '/../includes/account-page-start.php';
?>
<main class="account-page">
    <a class="account-back" href="<?= accountEscape($roomUrl) ?>">← <?= $isTierBooking ? 'Quay lại hạng phòng' : 'Quay lại phòng' ?></a>
    <h1>Xác nhận đặt phòng</h1>
    <?php if ($error !== ''): ?>
        <p class="account-message account-error" role="alert"><?= accountEscape($error) ?></p>
    <?php endif; ?>

    <?php if ($room && $total > 0): ?>
        <div class="account-checkout">
            <section class="account-card">
                <h2>Thông tin liên hệ</h2>
                <?php if (!$user): ?>
                    <p>Đăng nhập để dùng thông tin từ hồ sơ và lưu đơn vào tài khoản của bạn.</p>
                    <button type="button" class="account-button" data-account-login>Đăng nhập</button>
                <?php else: ?>
                    <p>Bạn có thể sửa email và số điện thoại dưới đây nếu đặt hộ.</p>
                    <form class="account-form" method="post">
                        <input type="hidden" name="payment_method" value="pay_at_hotel">
                        <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
                        <input type="hidden" name="quoted_total" value="<?= accountEscape((string) $total) ?>">
                        <label for="contactEmail">Email liên hệ</label>
                        <input type="email" id="contactEmail" name="contact_email" value="<?= accountEscape($email) ?>"
                            maxlength="254" autocomplete="section-booking email" required>
                        <label for="contactPhone">Số điện thoại liên hệ</label>
                        <input type="tel" id="contactPhone" name="contact_phone" value="<?= accountEscape($phone) ?>"
                            maxlength="32" autocomplete="section-booking tel" required>
                        <p class="account-note">Đơn sẽ được lưu trong tài khoản <?= accountEscape($user['Username']) ?> và chờ xác nhận.</p>
                        <label class="booking-terms">
                            <input type="checkbox" name="terms_accepted" value="1" <?= $termsAccepted ? 'checked' : '' ?> required>
                            <span>Tôi đồng ý với <a href="policies.php" target="_blank" rel="noopener">điều khoản và dịch vụ</a>.</span>
                        </label>
                        <button class="account-button">Gửi yêu cầu đặt phòng</button>
                    </form>
                <?php endif; ?>
            </section>
            <section class="account-card">
                <h2><?= accountEscape($isTierBooking ? ($tier === '' ? 'Chưa phân hạng' : 'Hạng ' . $tier) : 'Phòng ' . $room['RoomNumber']) ?></h2>
                <dl class="account-summary">
                    <dt>Phương thức thanh toán</dt><dd>Thanh toán tại khách sạn</dd>
                    <dt>Nhận phòng</dt><dd><?= $start->format('d/m/Y') ?></dd>
                    <dt>Trả phòng</dt><dd><?= $end->format('d/m/Y') ?></dd>
                    <dt>Thời gian lưu trú</dt><dd><?= $nights ?> đêm</dd>
                    <?php foreach ($services as $service): ?>
                        <dt><?= accountEscape($service['ServiceName']) ?></dt><dd><?= $guestCount ?> người</dd>
                    <?php endforeach; ?>
                    <dt>Tổng tiền</dt><dd><strong><?= number_format($total, 0, ',', '.') ?>đ</strong></dd>
                </dl>
            </section>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/account-page-end.php'; ?>
