
<?php

/* =========================
   KẾT NỐI DATABASE
========================= */

require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingAvailability.php';


/* =========================
   1. ĐỌC THAM SỐ GET
========================= */

function getRoomParam($name)
{
    $value = $_GET[$name] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}

$checkIn = getRoomParam('check_in');
$checkOut = getRoomParam('check_out');
$province = getRoomParam('province');
$locationRequired = $province === '';

$roomSize = getRoomParam('room_size');
$floor = getRoomParam('floor');
$balcony = getRoomParam('balcony');
$discount = getRoomParam('discount');

$roomSortOptions = [
    'popular' => 'Thịnh hành',
    'rating' => 'Đánh giá',
    'price_asc' => 'Giá thấp đến cao',
    'price_desc' => 'Giá cao đến thấp',
];
$roomSort = getRoomParam('sort');
if (!isset($roomSortOptions[$roomSort])) {
    $roomSort = 'popular';
}

$rooms = [];

$roomsPerPage = 5;
$roomPageValue = getRoomParam('room_page');
$roomPage = filter_var($roomPageValue, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]) ?: 1;
$totalRooms = 0;
$totalRoomPages = 1;

$roomLoadError = false;
$searchError = '';


/* =========================
   2. CHUẨN HÓA LOẠI PHÒNG
========================= */

switch (strtolower($roomSize)) {

    case 'small':
        $roomSize = 'Small';
        break;

    case 'large':
        $roomSize = 'Large';
        break;

    default:
        $roomSize = '';
        break;

}


/* =========================
   3. KIỂM TRA BỘ LỌC
========================= */

// Chỉ chấp nhận tầng 2 đến 5
if (!in_array(
    $floor,
    ['', '2', '3', '4', '5'],
    true
)) {
    $floor = '';
}

// Ban công
if ($balcony !== '1') {
    $balcony = '';
}

// Khuyến mãi
if ($discount !== '1') {
    $discount = '';
}


/* =========================
   4. KIỂM TRA NGÀY LƯU TRÚ
========================= */

function parseRoomSearchDate(string $value): ?DateTimeImmutable
{
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

$startDate = parseRoomSearchDate($checkIn);
$endDate = parseRoomSearchDate($checkOut);
if (($checkIn !== '' && $startDate === null) || ($checkOut !== '' && $endDate === null)) {
    $searchError = 'Ngày nhận hoặc trả phòng không hợp lệ.';
} elseif ($startDate && $checkIn < BookingAvailability::earliestCheckIn()) {
    $searchError = 'Ngày nhận phòng đã qua thời gian có thể đặt.';
} elseif ($startDate && $endDate && $endDate <= $startDate) {
    $searchError = 'Ngày trả phòng phải sau ngày nhận phòng.';
}
$validStayDates = $searchError === '' && $startDate !== null && $endDate !== null;
$numberOfNights = $validStayDates ? (int) $startDate->diff($endDate)->days : 0;
$availabilityStart = $startDate ?? new DateTimeImmutable(BookingAvailability::earliestCheckIn());
$availabilityEnd = $validStayDates ? $endDate : $availabilityStart->modify('+1 day');


/* =========================
   5. TRUY VẤN DANH SÁCH PHÒNG
========================= */

if ($searchError === '' && !$locationRequired) {

    try {
        BookingAvailability::expirePending($pdo);

        /* =========================
           SQL CƠ BẢN
        ========================= */

        $discountedPrice = 'GREATEST(0, rp.PricePerNight) * (1 - LEAST(100, GREATEST(0, COALESCE(rp.DiscountPercent, 0))) / 100)';
        $sql = "
            SELECT
                r.*,
                rp.PricePerNight,
                rp.DiscountPercent,
                $discountedPrice AS EffectivePrice,
                COALESCE(review_summary.AverageRating, 0) AS AverageRating

            FROM Rooms AS r

            INNER JOIN RoomPrices AS rp
                ON rp.Address = r.Address AND rp.RoomTier = r.RoomTier

            LEFT JOIN (
                SELECT RoomNumber, AVG(Rating) AS AverageRating
                FROM reviews
                GROUP BY RoomNumber
            ) AS review_summary ON review_summary.RoomNumber = r.RoomNumber

            WHERE r.Status = 'Available'
        ";

        $sql .= ' AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomId = r.Id AND '
            . BookingAvailability::ACTIVE_SQL
            . ' AND b.CheckInDate < :booking_check_out AND b.CheckOutDate > :booking_check_in)';
        $params = [
            'booking_check_out' => $availabilityEnd->format('Y-m-d'),
            'booking_check_in' => $availabilityStart->format('Y-m-d'),
        ];

        if ($province !== '') {
            $sql .= " AND TRIM(SUBSTRING_INDEX(r.Address, ',', -1)) = :province";
            $params['province'] = $province;
        }


        /* =========================
           LỌC THEO LOẠI PHÒNG
        ========================= */

        if ($roomSize !== '') {

            $sql .= "
                AND r.RoomType = :room_size
            ";

            $params['room_size'] = $roomSize;

        }


        /* =========================
           LỌC THEO BAN CÔNG
        ========================= */

        if ($balcony === '1') {

            $sql .= "
                AND r.HasBalcony = 1
            ";

        }


        /* =========================
           LỌC THEO TẦNG
        ========================= */

        if ($floor !== '') {

            $sql .= "
                AND LEFT(r.RoomNumber, 1) = :floor
            ";

            $params['floor'] = $floor;

        }


        /* =========================
           LỌC THEO KHUYẾN MÃI
        ========================= */

        if ($discount === '1') {

            $sql .= "
                AND rp.DiscountPercent > 0
            ";

        }


        /* =========================
           SẮP XẾP THEO SỐ PHÒNG
        ========================= */

        $roomOrderBy = match ($roomSort) {
            'popular' => 'COALESCE(r.CompletedBookingCount, 0) DESC',
            'rating' => 'AverageRating DESC, COALESCE(r.CompletedBookingCount, 0) DESC',
            default => 'EffectivePrice ASC',
        };
        $sql .= " ORDER BY $roomOrderBy, r.RoomNumber ASC, r.Id ASC";


        /* =========================
           THỰC HIỆN TRUY VẤN
        ========================= */

        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);

        $roomTiers = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tier = trim((string) ($row['RoomTier'] ?? ''));
            $row['EffectivePrice'] = (float) $row['EffectivePrice'];
            $group = $roomTiers[$tier] ?? [
                'representative' => $row,
                'available_rooms' => [],
                'highest_price' => $row['EffectivePrice'],
                'same_discount' => true,
            ];
            $group['available_rooms'][$row['Id']] = [
                'Address' => $row['Address'],
                'HasBalcony' => $row['HasBalcony'],
            ];
            $group['highest_price'] = max($group['highest_price'], $row['EffectivePrice']);
            $group['same_discount'] = $group['same_discount']
                && $row['PricePerNight'] === $group['representative']['PricePerNight']
                && $row['DiscountPercent'] === $group['representative']['DiscountPercent'];
            if ($row['EffectivePrice'] < $group['representative']['EffectivePrice']) {
                $group['representative'] = $row;
            }
            $roomTiers[$tier] = $group;
        }

        if ($roomSort === 'price_desc') {
            uasort($roomTiers, static fn ($left, $right) =>
                $right['representative']['EffectivePrice'] <=> $left['representative']['EffectivePrice']
            );
        }

        $totalRooms = count($roomTiers);
        $totalRoomPages = max(1, (int) ceil($totalRooms / $roomsPerPage));
        $roomPage = min($roomPage, $totalRoomPages);
        $visibleTiers = array_slice($roomTiers, ($roomPage - 1) * $roomsPerPage, $roomsPerPage, true);
        $results = array_column($visibleTiers, 'representative');

        $primaryRoomImages = [];

        if ($results !== []) {
            try {
                $imageColumns = $pdo->query('SHOW COLUMNS FROM roomimages')
                    ->fetchAll(PDO::FETCH_COLUMN);
                $imageColumnMap = [];
                foreach ($imageColumns as $column) {
                    $imageColumnMap[strtolower($column)] = $column;
                }
                $findImageColumn = static function (array $names) use ($imageColumnMap) {
                    foreach ($names as $name) {
                        if (isset($imageColumnMap[strtolower($name)])) {
                            return $imageColumnMap[strtolower($name)];
                        }
                    }
                    return null;
                };
                $linkColumn = $findImageColumn(['RoomNumber', 'RoomId']);
                $usesTierImages = isset($imageColumnMap['address'], $imageColumnMap['roomtier']);
                $pathColumn = $findImageColumn([
                    'ImagePath', 'ImageUrl', 'FilePath', 'PhotoPath',
                    'Image', 'ImageName', 'FileName', 'Path', 'Url'
                ]);
                $primaryColumn = $findImageColumn(['IsPrimary']);
                $sortColumn = $findImageColumn(['SortOrder', 'DisplayOrder', 'Id']);

                if ((!$usesTierImages && !$linkColumn) || !$pathColumn || !$primaryColumn) {
                    throw new RuntimeException('Missing room image link, path or IsPrimary column.');
                }

                $roomLink = $usesTierImages || strtolower($linkColumn) === 'roomid' ? 'Id' : 'RoomNumber';
                $imageRoomKeys = array_column($results, 'Id');
                $placeholders = implode(',', array_fill(0, count($imageRoomKeys), '?'));
                $quoteImageColumn = static function ($column) {
                    return '`' . str_replace('`', '``', $column) . '`';
                };
                $pathField = $quoteImageColumn($pathColumn);
                $primaryField = $quoteImageColumn($primaryColumn);
                $sortSql = $sortColumn ? 'i.' . $quoteImageColumn($sortColumn) . ' ASC, ' : '';
                $imageJoin = $usesTierImages
                    ? 'i.Address = r.Address AND i.RoomTier = r.RoomTier'
                    : 'i.' . $quoteImageColumn($linkColumn) . ' = r.' . $roomLink;

                // Fetch primary images only for the rooms on the current page.
                $imageStmt = $pdo->prepare("
                    SELECT r.Id AS RoomKey, i.$pathField AS ImagePath
                    FROM rooms r
                    INNER JOIN roomimages i ON $imageJoin
                    WHERE i.$primaryField = 1 AND r.Id IN ($placeholders)
                        AND i.$pathField IS NOT NULL AND TRIM(i.$pathField) <> ''
                    ORDER BY {$sortSql}i.$pathField ASC
                ");
                $imageStmt->execute($imageRoomKeys);
                foreach ($imageStmt->fetchAll(PDO::FETCH_ASSOC) as $imageRow) {
                    $key = (string) $imageRow['RoomKey'];
                    if (!isset($primaryRoomImages[$key])) {
                        $primaryRoomImages[$key] = trim((string) $imageRow['ImagePath']);
                    }
                }
            } catch (PDOException | RuntimeException $e) {
                error_log('Primary room images: ' . $e->getMessage());
            }
        }


        /* =========================
           6. CHUẨN HÓA DỮ LIỆU
        ========================= */

        foreach ($visibleTiers as $tier => $group) {
            $row = $group['representative'];

            $rooms[] = [

                'room_tier' => (string) $tier,
                'available_rooms' => $group['available_rooms'],
                'has_variable_price' => $group['highest_price'] > $row['EffectivePrice'],
                'same_discount' => $group['same_discount'],

                // Primary image; use the default if none has been assigned.
                'image' =>
                    $primaryRoomImages[(string) $row['Id']]
                        ?? 'assets/images/default-room.jpg',

                'price_per_night' =>
                    (float) $row['PricePerNight'],

                'discount_percent' =>
                    (float) $row['DiscountPercent']

            ];

        }

    } catch (PDOException $e) {

        error_log(
            'Lỗi tải danh sách phòng: '
            . $e->getMessage()
        );

        $roomLoadError = true;

    }

}

?>
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Đặt phòng</title>

    <!-- HEADER -->
    <link
        rel="stylesheet"
        href="assets/css/header.css"
    >

    <!-- DESIGN SYSTEM -->
    <link
        rel="stylesheet"
        href="assets/css/design-system.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/design-system.css') ?>"
    >

    <!-- THANH TÌM KIẾM -->
    <link
        rel="stylesheet"
        href="assets/css/room-search.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/room-search.css') ?>"
    >

    <!-- BỘ LỌC -->
    <link
        rel="stylesheet"
        href="assets/css/Room-filter.css"
    >

    <!-- GIAO DIỆN TRANG PHÒNG -->
    <link
        rel="stylesheet"
        href="assets/css/rooms.css"
    >

    <!-- DANH SÁCH PHÒNG -->
    <link
        rel="stylesheet"
        href="assets/css/room-list.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/room-list.css') ?>"
    >

    <!-- ĐĂNG NHẬP -->
    <link
        rel="stylesheet"
        href="assets/css/login-modal.css"
    >

    <!-- ĐĂNG KÝ -->
    <link
        rel="stylesheet"
        href="assets/css/register-modal.css"
    >

    <!-- GOOGLE FONT ALLURA -->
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
         MODAL ĐĂNG NHẬP / ĐĂNG KÝ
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
         NỘI DUNG TRANG PHÒNG
    ========================= -->

    <main class="rooms-page">

        <div class="rooms-container">


            <!-- BỘ LỌC BÊN TRÁI -->

            <?php
                include __DIR__ . '/../includes/Room-filter.php';
            ?>


            <!-- DANH SÁCH BÊN PHẢI -->

            <section class="rooms-list">

                <form class="room-sort-bar" id="roomSortForm" action="rooms.php" method="GET">
                    <?php foreach (['check_in', 'check_out', 'province', 'room_size', 'floor', 'balcony', 'discount'] as $sortParam): ?>
                        <?php if (isset($_GET[$sortParam]) && is_string($_GET[$sortParam]) && $_GET[$sortParam] !== ''): ?>
                            <input type="hidden" name="<?= $sortParam ?>" value="<?= htmlspecialchars($_GET[$sortParam], ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <label for="roomSort">Sắp xếp theo</label>
                    <select id="roomSort" name="sort">
                        <?php foreach ($roomSortOptions as $sortValue => $sortLabel): ?>
                            <option value="<?= $sortValue ?>" <?= $roomSort === $sortValue ? 'selected' : '' ?>><?= $sortLabel ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" id="roomSortSubmit">Áp dụng</button>
                </form>

                <?php
                    include __DIR__ . '/../includes/room-list.php';
                ?>

            </section>

        </div>

    </main>


    <!-- =========================
         JAVASCRIPT
    ========================= -->

    <script src="assets/js/header.js"></script>

    <script src="assets/js/Room-filter.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/Room-filter.js') ?>"></script>

    <script src="assets/js/rooms.js"></script>

    <script src="assets/js/login-modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/login-modal.js') ?>"></script>

    <script src="assets/js/register-modal.js"></script>

    <script src="assets/js/room-search.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/room-search.js') ?>"></script>
    <script src="assets/js/room-booking-calendar.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/room-booking-calendar.js') ?>"></script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>

</html>
