
<?php

/* =========================
   XÁC ĐỊNH TRANG HIỆN TẠI
========================= */

$searchPage = $legacyPageName ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
$isHomePage = $searchPage === 'home.php';
$isRoomDetailPage = $searchPage === 'room-detail.php';
$isRoomListPage = $searchPage === 'rooms.php';
$usesRoomCalendar = $isHomePage || $isRoomDetailPage || $isRoomListPage;
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/BookingAvailability.php';
$minimumCheckIn = BookingAvailability::earliestCheckIn();
$minimumCheckOut = (new DateTimeImmutable($minimumCheckIn))->modify('+1 day')->format('Y-m-d');


/* =========================
   LẤY THÔNG TIN TÌM KIẾM
========================= */

$selectedCheckIn =
    $_GET['check_in'] ?? '';

$selectedCheckOut =
    $_GET['check_out'] ?? '';

$selectedProvince = $_GET['province'] ?? '';
$selectedProvince = is_string($selectedProvince) ? trim($selectedProvince) : '';
$provinceOptions = [];
$provinceLoadError = false;

if (!$isRoomDetailPage) {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';

    try {
        // Address may be a province name or a full address ending in the province.
        $provinceOptions = $pdo->query("
            SELECT DISTINCT TRIM(SUBSTRING_INDEX(Address, ',', -1)) AS Province
            FROM rooms
            WHERE Status = 'Available' AND Address IS NOT NULL
                AND TRIM(SUBSTRING_INDEX(Address, ',', -1)) <> ''
            ORDER BY Province
        ")->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log('Province search: ' . $e->getMessage());
        $provinceLoadError = true;
    }
}


// Đảm bảo dữ liệu là chuỗi
$selectedCheckIn = is_string($selectedCheckIn)
    ? $selectedCheckIn
    : '';

$selectedCheckOut = is_string($selectedCheckOut)
    ? $selectedCheckOut
    : '';

/* =========================
   GIỮ TRẠNG THÁI BỘ LỌC
========================= */

$selectedFloor =
    $_GET['floor'] ?? '';

$selectedBalcony =
    $_GET['balcony'] ?? '';

$selectedDiscount =
    $_GET['discount'] ?? '';

$selectedFloor = is_string($selectedFloor)
    && in_array(
        $selectedFloor,
        ['', '2', '3', '4', '5'],
        true
    )
        ? $selectedFloor
        : '';

$selectedBalcony =
    $selectedBalcony === '1' ? '1' : '';

$selectedDiscount =
    $selectedDiscount === '1' ? '1' : '';

?>

<section class="room-search-section<?= $isRoomDetailPage ? ' room-search-section--detail' : '' ?>">

    <!-- =========================
         TIÊU ĐỀ
    ========================= -->

    <?php if (!$usesRoomCalendar): ?>
    <div class="room-search-heading">

        <h2>
            Tìm phòng trống cho chuyến đi của bạn
        </h2>

    </div>
    <?php endif; ?>


    <!-- =========================
         FORM TÌM KIẾM
    ========================= -->

    <form
        class="room-search-form<?= $isRoomListPage ? ' room-search-form--auto' : '' ?>"
        action="<?= $isRoomDetailPage
            ? 'room-detail.php'
            : 'rooms.php' ?>"
        method="GET"
        id="roomSearchForm"
        data-server-now="<?= (int) (microtime(true) * 1000) ?>"
        <?= $isHomePage ? 'data-home-search' : '' ?>
        <?= $isRoomListPage ? 'data-auto-search' : '' ?>
    >

        <?php if (!$isRoomDetailPage && isset($roomSortOptions, $roomSort)): ?>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($roomSort, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>


        <!-- =========================
             GIỮ THÔNG TIN CHI TIẾT
        ========================= -->

        <?php if ($isRoomDetailPage): ?>
            <?php foreach ($detailParams as $name => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>">
            <?php endforeach; ?>
        <?php endif; ?>


        <?php if (!$isRoomDetailPage) require __DIR__ . '/room-search-province.php'; ?>

        <!-- =========================
             NGÀY NHẬN PHÒNG
        ========================= -->

        <div class="search-field">

            <label for="checkIn">
                Ngày nhận phòng
            </label>

            <input
                type="<?= $usesRoomCalendar ? 'text' : 'date' ?>"
                id="checkIn"
                min="<?= $minimumCheckIn ?>"
                <?= $usesRoomCalendar ? 'readonly inputmode="none" aria-haspopup="dialog" placeholder="Chọn ngày"' : '' ?>
                name="check_in"
                value="<?= htmlspecialchars(
                    $selectedCheckIn,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                <?= $isRoomListPage ? '' : 'required' ?>
            >

        </div>


        <!-- =========================
             NGÀY TRẢ PHÒNG
        ========================= -->

        <div class="search-field">

            <label for="checkOut">
                Ngày trả phòng
            </label>

            <input
                type="<?= $usesRoomCalendar ? 'text' : 'date' ?>"
                id="checkOut"
                min="<?= $minimumCheckOut ?>"
                <?= $usesRoomCalendar ? 'readonly inputmode="none" aria-haspopup="dialog" placeholder="Chọn ngày"' : '' ?>
                name="check_out"
                value="<?= htmlspecialchars(
                    $selectedCheckOut,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                <?= $isRoomListPage ? '' : 'required' ?>
            >

        </div>


        <!-- =========================
             GIỮ ĐIỀU KIỆN LỌC
             CHỈ DÙNG CHO rooms.php
        ========================= -->

        <?php if (!$isRoomDetailPage): ?>

            <input
                type="hidden"
                name="floor"
                id="searchFloor"
                value="<?= htmlspecialchars(
                    $selectedFloor,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="balcony"
                id="searchBalcony"
                value="<?= htmlspecialchars(
                    $selectedBalcony,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="discount"
                id="searchDiscount"
                value="<?= htmlspecialchars(
                    $selectedDiscount,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

        <?php endif; ?>


        <!-- =========================
             NÚT TÌM KIẾM TRANG CHỦ
        ========================= -->

        <?php if (!$isRoomListPage && !$isRoomDetailPage): ?>
        <div class="search-button-wrapper">

            <button
                type="submit"
                class="search-room-button"
            >

                Tìm phòng

            </button>

        </div>
        <?php endif; ?>

    </form>

    <?php if ($usesRoomCalendar): ?>
        <?php $calendarData = $isRoomDetailPage ? $roomCalendarData : ['serverNow' => (int) (microtime(true) * 1000), 'ranges' => []]; ?>
        <script type="application/json" id="roomCalendarData"><?= json_encode($calendarData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        <dialog id="roomDateDialog" class="room-date-dialog" aria-labelledby="roomDateTitle">
            <div class="room-date-heading">
                <h2 id="roomDateTitle">Chọn ngày nhận phòng</h2>
                <button type="button" id="roomDateClose" aria-label="Đóng">&times;</button>
            </div>
            <div class="room-date-navigation">
                <button type="button" id="roomDatePrevious" aria-label="Tháng trước">&#8249;</button>
                <strong id="roomDateMonth" aria-live="polite"></strong>
                <button type="button" id="roomDateNext" aria-label="Tháng sau">&#8250;</button>
            </div>
            <div class="room-date-weekdays" aria-hidden="true"><span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span></div>
            <div id="roomDateGrid" class="room-date-grid" role="group" aria-label="Ngày trong tháng"></div>
        </dialog>
        <p id="roomStayError" class="room-stay-error" role="alert" hidden></p>
    <?php endif; ?>
</section>
