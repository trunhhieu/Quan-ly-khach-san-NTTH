
<?php

/* =========================
   KẾT NỐI DATABASE
========================= */

require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingAvailability.php';


/* =========================
   LẤY ID PHÒNG TỪ URL
========================= */

$roomId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$isTierDetail = array_key_exists('tier', $_GET);
$tier = $_GET['tier'] ?? '';
$catalogParams = [];
foreach (['province', 'address', 'room_size', 'floor', 'balcony', 'discount', 'sort'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key]) && trim($_GET[$key]) !== '') {
        $catalogParams[$key] = trim($_GET[$key]);
    }
}
if (($isTierDetail && !is_string($tier)) || (!$isTierDetail && (!$roomId || $roomId < 1))) {

    http_response_code(404);

    exit('Không tìm thấy phòng.');

}


/* =========================
   NGÀY LƯU TRÚ
========================= */

$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';

$checkIn = is_string($checkIn)
    ? $checkIn
    : '';

$checkOut = is_string($checkOut)
    ? $checkOut
    : '';

$numberOfNights = 0;
$dateError = '';


/* =========================
   KIỂM TRA ĐỊNH DẠNG NGÀY
========================= */

function parseDetailDate($value)
{
    if (!is_string($value)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        str_replace("\0", '', $value)
    );

    if (
        !$date ||
        $date->format('Y-m-d') !== $value
    ) {
        return null;
    }

    return $date;
}


/* =========================
   KIỂM TRA NGÀY LƯU TRÚ
========================= */

if ($checkIn !== '' || $checkOut !== '') {

    $startDate = parseDetailDate($checkIn);
    $endDate = parseDetailDate($checkOut);

    $today = new DateTimeImmutable(BookingAvailability::earliestCheckIn(), new DateTimeZone('Asia/Ho_Chi_Minh'));

    $isValidPartialStay = $isTierDetail && (
        ($checkIn === '' && $endDate && $endDate > $today)
        || ($checkOut === '' && $startDate && $startDate >= $today)
    );
    if ((!$startDate || !$endDate) && !$isValidPartialStay) {

        $dateError =
            'Ngày lưu trú không hợp lệ.';

    } elseif ($startDate && $startDate < $today) {

        $dateError =
            'Ngày nhận phòng không được ở quá khứ.';

    } elseif ($startDate && $endDate && $endDate <= $startDate) {

        $dateError =
            'Ngày trả phòng phải sau ngày nhận phòng.';

    } elseif ($startDate && $endDate) {

        $numberOfNights = (int) $startDate
            ->diff($endDate)
            ->days;

    }

}


/* =========================
   LẤY THÔNG TIN PHÒNG
========================= */

try {
    BookingAvailability::expirePending($pdo);

    if ($isTierDetail) {
        $conditions = ["r.Status = 'Available'"];
        $columns = $pdo->query('SHOW COLUMNS FROM rooms')->fetchAll(PDO::FETCH_COLUMN);
        $params = [];
        if (in_array('roomtier', array_map('strtolower', $columns), true)) {
            $conditions[] = "COALESCE(r.RoomTier, '') = :tier";
            $params['tier'] = $tier;
        } elseif ($tier !== '') {
            $conditions[] = '1 = 0';
        }
        if (isset($catalogParams['province'])) {
            $conditions[] = "TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) = :province";
            $params['province'] = $catalogParams['province'];
        }
        if (isset($catalogParams['address'])) {
            $conditions[] = 'r.Address = :address';
            $params['address'] = $catalogParams['address'];
        }
        $size = ucfirst(strtolower($catalogParams['room_size'] ?? ''));
        if (in_array($size, ['Small', 'Large'], true)) {
            $conditions[] = 'r.RoomType = :size';
            $params['size'] = $size;
        }
        $floor = $catalogParams['floor'] ?? '';
        if (in_array($floor, ['2', '3', '4', '5'], true)) {
            $conditions[] = 'LEFT(r.RoomNumber, 1) = :floor';
            $params['floor'] = $floor;
        }
        if (($catalogParams['balcony'] ?? '') === '1') {
            $conditions[] = 'r.HasBalcony = 1';
        }
        if (($catalogParams['discount'] ?? '') === '1') {
            $conditions[] = 'rp.DiscountPercent > 0';
        }
        $quoteStart = $dateError === '' && isset($startDate)
            ? $startDate : new DateTimeImmutable(BookingAvailability::earliestCheckIn());
        $quoteEnd = $numberOfNights > 0 ? $endDate : $quoteStart->modify('+1 day');
        $params['check_in'] = $quoteStart->format('Y-m-d');
        $params['check_out'] = $quoteEnd->format('Y-m-d');
        $where = implode(' AND ', $conditions);
        $activeBooking = BookingAvailability::ACTIVE_SQL;
        $stmt = $pdo->prepare("
            SELECT r.*, rp.PricePerNight, rp.DiscountPercent,
                NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomId = r.Id AND $activeBooking
                    AND b.CheckInDate < :check_out AND b.CheckOutDate > :check_in) AS CanBook,
                GREATEST(0, rp.PricePerNight) * (1 - LEAST(100, GREATEST(0, COALESCE(rp.DiscountPercent, 0))) / 100) AS EffectivePrice
            FROM rooms r INNER JOIN roomprices rp ON rp.Address = r.Address AND rp.RoomTier = r.RoomTier
            WHERE $where
            ORDER BY CanBook DESC, EffectivePrice ASC, r.RoomNumber ASC, r.Id ASC
        ");
        $stmt->execute($params);
        $tierRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $room = $tierRooms[0] ?? null;
        $roomId = $room['Id'] ?? null;
    } else {
    $sql = "
        SELECT
            r.Id,
            r.RoomNumber,
            r.RoomType,
            r.HasBalcony,
            r.Status,
            r.Address,
            r.Location,
            rp.PricePerNight,
            rp.DiscountPercent

        FROM rooms AS r

        LEFT JOIN roomprices AS rp
            ON rp.Address = r.Address AND rp.RoomTier = r.RoomTier

        WHERE r.Id = :room_id

        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'room_id' => $roomId
    ]);

    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {

    error_log(
        'Lỗi tải chi tiết phòng: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Không thể tải thông tin phòng.');

}


/* =========================
   KIỂM TRA PHÒNG
========================= */

if (!$room) {

    http_response_code(404);

    exit($isTierDetail ? 'Hạng phòng không có phòng phù hợp.' : 'Phòng không tồn tại.');

}

if ($room['Status'] !== 'Available') {

    http_response_code(404);

    exit('Phòng hiện không thể đặt.');

}


/* =========================
   THÔNG TIN CƠ BẢN
========================= */

$roomNumber = (string) $room['RoomNumber'];
if ($isTierDetail) {
    $tier = trim((string) ($room['RoomTier'] ?? ''));
}
$roomTitle = $isTierDetail ? ($tier === '' ? 'Chưa phân hạng' : 'Hạng ' . $tier) : 'Phòng ' . $roomNumber;
$detailParams = ($isTierDetail ? ['tier' => $tier] : ['id' => $roomId]) + $catalogParams;

$roomType = (string) $room['RoomType'];

$roomTypeLabel = [
    'Small' => 'Nhỏ',
    'Large' => 'Lớn',
][$roomType] ?? $roomType;

$roomFloor = substr($roomNumber, 0, 1);

$hasBalcony = (bool) $room['HasBalcony'];

if ($isTierDetail) {
    $showTierFloor = isset($params['floor']);
    $showTierRoomType = isset($params['size']);
    $availableTierRooms = array_column(array_filter(
        $tierRooms,
        static fn ($option) => (bool) $option['CanBook']
    ), null, 'Id');
}


/* =========================
   GIÁ PHÒNG
========================= */

$hasRoomPrice =
    $room['PricePerNight'] !== null;

$originalPrice = $hasRoomPrice
    ? max(0, (float) $room['PricePerNight'])
    : 0;

$discount = max(
    0,
    min(
        100,
        (float) ($room['DiscountPercent'] ?? 0)
    )
);

$finalPrice =
    $originalPrice * (1 - $discount / 100);


/* =========================
   TÍNH TỔNG TIỀN PHÒNG
========================= */

$totalRoomPrice =
    $finalPrice * $numberOfNights;

$roomCalendarData = ['serverNow' => (int) (microtime(true) * 1000), 'ranges' => [], 'unavailable' => true];
try {
    $roomCalendarData = BookingAvailability::calendarData($pdo, $isTierDetail
        ? array_values(array_unique(array_column($tierRooms, 'Id'))) : (int) $roomId);
} catch (PDOException $exception) {
    error_log('Room calendar: ' . $exception->getMessage());
}
$roomBookingConflict = !empty($roomCalendarData['unavailable']);
if ($isTierDetail) {
    $roomBookingConflict = $roomBookingConflict || ($numberOfNights > 0 && !$room['CanBook']);
} elseif ($numberOfNights > 0) {
    try {
        $roomBookingConflict = BookingAvailability::hasConflict($pdo, (int) $roomId, $checkIn, $checkOut);
    } catch (PDOException $exception) {
        error_log('Room availability: ' . $exception->getMessage());
        $roomBookingConflict = true;
    }
}


/* =========================
   ĐỊNH DẠNG GIÁ TIỀN
========================= */

function formatDetailPrice($price)
{
    return number_format(
        (float) $price,
        0,
        ',',
        '.'
    ) . 'đ';
}


/* =========================
   ĐƯỜNG DẪN QUAY LẠI
========================= */

$backParams = [];

if ($numberOfNights > 0) {

    $backParams['check_in'] = $checkIn;
    $backParams['check_out'] = $checkOut;

}

$backParams += $catalogParams;
unset($backParams['address']);
if (!$isTierDetail) {
    $backParams['room_size'] = $roomType;
}

$backUrl = 'rooms.php?' .
    http_build_query($backParams);

// Load reviews once so their summary is also available beside the room title.
ob_start();
include __DIR__ . '/../includes/room-detail-reviews.php';
$roomReviewsHtml = ob_get_clean();

?>
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= htmlspecialchars(
            $roomTitle,
            ENT_QUOTES,
            'UTF-8'
        ) ?> - NTTH Hotel
    </title>


    <!-- =========================
         HEADER
    ========================= -->

    <link
        rel="stylesheet"
        href="assets/css/header.css"
    >


    <!-- =========================
         LOGIN / REGISTER
    ========================= -->

    <link
        rel="stylesheet"
        href="assets/css/login-modal.css"
    >

    <link
        rel="stylesheet"
        href="assets/css/register-modal.css"
    >


    <!-- =========================
         THANH TÌM KIẾM
    ========================= -->

    <link
        rel="stylesheet"
        href="assets/css/design-system.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/design-system.css') ?>"
    >
    <link
        rel="stylesheet"
        href="assets/css/room-search.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/room-search.css') ?>"
    >


    <!-- =========================
         TRANG CHI TIẾT PHÒNG
    ========================= -->

    <link
        rel="stylesheet"
        href="assets/css/room-detail.css"
    >
    <link
        rel="stylesheet"
        href="assets/css/room-detail-figma.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/room-detail-figma.css') ?>"
    >


    <!-- =========================
         GOOGLE FONT
    ========================= -->

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Allura&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="assets/css/site-footer.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/site-footer.css') ?>">
</head>

<body>


    <!-- =========================
         HEADER
    ========================= -->

    <?php
        include __DIR__ . '/../includes/header.php';
    ?>


    <!-- =========================
         LOGIN / REGISTER MODAL
    ========================= -->

    <?php
        include __DIR__ . '/../includes/auth-modals.php';
    ?>


    <!-- =========================
         THANH TÌM KIẾM
    ========================= -->

    <?php
        include __DIR__ . '/../includes/room-search.php';
    ?>


    <!-- =========================
         NỘI DUNG CHI TIẾT PHÒNG
    ========================= -->

    <main class="room-detail-page">

        <div class="room-detail-container">


            <!-- =========================
                 ĐƯỜNG DẪN QUAY LẠI
            ========================= -->

            <div class="room-detail-breadcrumb">

                <a
                    href="<?= htmlspecialchars(
                        $backUrl,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >
                    Danh sách phòng
                </a>

                <span>/</span>

                <span>
                    <?= htmlspecialchars(
                        $roomTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

            </div>


            <!-- =========================
                 TÊN PHÒNG
            ========================= -->

            <section class="room-detail-heading">

                <div class="room-detail-eyebrow">KHÔNG GIAN LƯU TRÚ</div>

                <h1>
                    <?= htmlspecialchars(
                        $roomTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h1>

                <?php if (!$reviewLoadError): ?>
                    <a class="room-heading-rating" href="#room-reviews">
                        <?php if ($totalReviews > 0): ?>
                            <span class="room-heading-rating-star" aria-hidden="true">★</span>
                            <strong><?= number_format($averageRating, 1, ',', '.') ?> / 5</strong>
                            <span>· <?= $totalReviews ?> đánh giá</span>
                        <?php else: ?>
                            <span>Chưa có đánh giá</span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <?php if (!$isTierDetail): ?>
                <p>

                    <?= htmlspecialchars(
                        $roomTypeLabel,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    |

                    Tầng <?= htmlspecialchars(
                        $roomFloor,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    |

                    <?= $hasBalcony
                        ? 'Có ban công'
                        : 'Không có ban công' ?>

                </p>
                <?php endif; ?>

            </section>


            <!-- =========================
                 THƯ VIỆN ẢNH PHÒNG
            ========================= -->

            <section class="room-detail-gallery-section">

    <?php
        include __DIR__ . '/../includes/room-detail-gallery.php';
    ?>

</section>


            <!-- =========================
                 THÔNG TIN PHÒNG
            ========================= -->

            <section class="room-detail-info-section">

                <h2><?= $isTierDetail ? 'Thông tin hạng phòng' : 'Thông tin phòng' ?></h2>

                <div class="room-detail-info">

                    <?php if ($isTierDetail): ?>
                        <p>Còn <?= count($availableTierRooms) ?> phòng trống</p>
                        <?php
                        $infoRooms = $availableTierRooms;
                        $infoProvince = $catalogParams['province'] ?? 'Tất cả địa điểm';
                        $infoFloor = $showTierFloor ? $floor : '';
                        $infoRoomType = $showTierRoomType ? $roomType : '';
                        include __DIR__ . '/../includes/room-tier-info.php';
                        ?>
                    <?php else: ?>
                    <p style="grid-column: 1 / -1; overflow-wrap: anywhere;">
                        <strong>Địa chỉ:</strong>
                        <?= htmlspecialchars(
                            trim((string) ($room['Location'] ?? '')) !== ''
                                ? trim((string) $room['Location'])
                                : 'Chưa cập nhật',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <!-- SỐ PHÒNG -->

                    <p>
                        <strong>Số phòng:</strong>

                        <?= htmlspecialchars(
                            $roomNumber,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>


                    <!-- LOẠI PHÒNG -->

                    <p>
                        <strong>Loại phòng:</strong>

                        <?= htmlspecialchars(
                            $roomTypeLabel,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>


                    <!-- TẦNG -->

                    <p>
                        <strong>Tầng:</strong>

                        <?= htmlspecialchars(
                            $roomFloor,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>


                    <!-- BAN CÔNG -->

                    <p>
                        <strong>Ban công:</strong>

                        <?= $hasBalcony
                            ? 'Có'
                            : 'Không' ?>
                    </p>
                    <?php endif; ?>

                </div>

            </section>


            <!-- =========================
                 DỊCH VỤ BỔ SUNG
                 LẤY TỪ DATABASE services
            ========================= -->

            <?php
                include __DIR__ . '/../includes/room-detail-services.php';
            ?>


            <!-- =========================
                 GIÁ PHÒNG VÀ TỔNG TIỀN
            ========================= -->

            <section
                class="room-detail-price-section"
                id="roomPriceSection"
                data-room-price="<?= $hasRoomPrice
                    ? $finalPrice
                    : 0 ?>"
                data-nights="<?= $numberOfNights ?>"
                <?= $isTierDetail ? 'data-tier-detail' : '' ?>
                aria-label="Chi phí lưu trú và thanh toán"
            >

                <div class="room-price-eyebrow">CHI PHÍ LƯU TRÚ</div>

                <h2>
                    Giá phòng và tổng tiền
                </h2>


                <!-- =========================
                     CHƯA CÓ GIÁ
                ========================= -->

                <?php if (!$hasRoomPrice): ?>

                    <p>
                        Phòng hiện chưa được
                        thiết lập giá.
                    </p>


                <!-- =========================
                     ĐÃ CÓ GIÁ
                ========================= -->

                <?php else: ?>


                    <!-- =========================
                         GIÁ GỐC VÀ GIẢM GIÁ
                    ========================= -->

                    <?php if ($discount > 0): ?>

                        <p>

                            Giá gốc mỗi đêm:

                            <del>
                                <?= formatDetailPrice(
                                    $originalPrice
                                ) ?>
                            </del>

                        </p>

                        <p>
                            Giảm giá:
                            <?= $discount + 0 ?>%
                        </p>

                    <?php endif; ?>


                    <!-- =========================
                         CHI TIẾT GIÁ
                    ========================= -->

                    <div class="room-price-summary">


                        <!-- GIÁ MỖI ĐÊM -->

                        <div class="room-price-row">

                            <span>
                                Giá phòng mỗi đêm
                            </span>

                            <strong>
                                <?= formatDetailPrice(
                                    $finalPrice
                                ) ?>
                            </strong>

                        </div>


                        <!-- SỐ ĐÊM -->

                        <div class="room-price-row">

                            <span>
                                Số đêm lưu trú
                            </span>

                            <strong id="roomNightCount">
                                <?= $numberOfNights ?> đêm
                            </strong>

                        </div>


                        <!-- TIỀN PHÒNG -->

                        <div class="room-price-row">

                            <span>
                                Tổng tiền phòng
                            </span>

                            <strong id="roomOnlyTotal">

                                <?= formatDetailPrice(
                                    $totalRoomPrice
                                ) ?>

                            </strong>

                        </div>


                        <!-- TIỀN DỊCH VỤ -->

                        <div class="room-price-row">

                            <span>
                                Chi phí dịch vụ bổ sung
                            </span>

                            <strong id="roomServicePrice">
                                0đ
                            </strong>

                        </div>


                        <!-- =========================
                             TỔNG TIỀN CUỐI
                        ========================= -->

                        <div
                            class="room-price-row room-price-total"
                        >

                            <span>
                                <strong>
                                    Tổng tiền dự kiến
                                </strong>
                            </span>

                            <strong id="roomGrandTotal" aria-live="polite" aria-atomic="true">

                                <?= $numberOfNights > 0
                                    ? formatDetailPrice(
                                        $totalRoomPrice
                                    )
                                    : '—' ?>

                            </strong>

                        </div>

                        <div class="room-payment-actions">
                            <p id="roomBookingConflict" class="room-detail-availability-error" role="alert" <?= $roomBookingConflict ? '' : 'hidden' ?>><?= $isTierDetail ? 'Hạng này đã hết phòng trong khoảng ngày đã chọn.' : 'Phòng không trống trong khoảng ngày này. Vui lòng chọn ngày khác.' ?></p>
                            <button
                                type="button"
                                class="room-booking-button"
                                id="roomPaymentButton"
                                data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>"
                                data-booking-room-id="<?= (int) $roomId ?>"
                                data-booking-conflict="<?= $roomBookingConflict ? '1' : '0' ?>"
                                data-booking-check-in="<?= htmlspecialchars($checkIn, ENT_QUOTES, 'UTF-8') ?>"
                                data-booking-check-out="<?= htmlspecialchars($checkOut, ENT_QUOTES, 'UTF-8') ?>"
                                <?= !$roomBookingConflict && $numberOfNights > 0 && is_finite($totalRoomPrice) && $totalRoomPrice > 0 ? '' : 'hidden' ?>
                            >
                                Thanh toán
                            </button>
                        </div>

                    </div>


                    <!-- =========================
                         KIỂM TRA NGÀY
                    ========================= -->

                    <?php if ($dateError !== ''): ?>

                        <p class="room-detail-date-error">

                            <?= htmlspecialchars(
                                $dateError,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>

                    <?php elseif ($numberOfNights === 0): ?>

                        <p class="room-detail-date-notice">

                            Vui lòng chọn ngày nhận phòng
                            và ngày trả phòng để tính
                            tổng tiền chuyến đi.

                        </p>

                    <?php endif; ?>


                    <!-- =========================
                         NÚT ĐẶT PHÒNG
                         SẼ TRIỂN KHAI SAU
                    ========================= -->

                    <!--
                    <button
                        type="button"
                        class="room-booking-button"
                        id="bookRoomButton"
                    >
                        Đặt phòng ngay
                    </button>
                    -->


                <?php endif; ?>

            </section>


            <!-- =========================
                 ĐÁNH GIÁ KHÁCH HÀNG
            ========================= -->

            <?php
                echo $roomReviewsHtml;
            ?>


        </div>

    </main>




    <!-- =========================
         JAVASCRIPT
    ========================= -->

    <?php require __DIR__ . '/../includes/room-payment-dialog.php'; ?>
    <script src="assets/js/header.js"></script>

    <script src="assets/js/login-modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/login-modal.js') ?>"></script>

    <script src="assets/js/register-modal.js"></script>

    <script src="assets/js/room-search.js"></script>
    <script src="assets/js/room-booking-calendar.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/room-booking-calendar.js') ?>"></script>

    <!-- TÍNH TIỀN DỊCH VỤ -->

    <script src="assets/js/room-detail-services.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/room-detail-services.js') ?>"></script>
    <script src="assets/js/room-detail-gallery.js"></script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>

</html>
