
<?php

/* =========================
   ROOM LIST
========================= */

// Dữ liệu phòng từ rooms.php
$rooms = $rooms ?? [];

$roomLoadError = $roomLoadError ?? false;

$roomPage = $roomPage ?? 1;
$totalRoomPages = $totalRoomPages ?? 1;
$roomPageParams = [];
foreach (['check_in', 'check_out', 'province', 'room_size', 'floor', 'balcony', 'discount', 'sort'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key]) && $_GET[$key] !== '') {
        $roomPageParams[$key] = $_GET[$key];
    }
}
$roomPageUrl = static function ($page) use ($roomPageParams) {
    return htmlspecialchars(
        'rooms.php?' . http_build_query(array_merge($roomPageParams, ['room_page' => $page])) . '#room-list',
        ENT_QUOTES,
        'UTF-8'
    );
};


/* =========================
   ĐỊNH DẠNG GIÁ TIỀN
========================= */

if (!function_exists('formatRoomPrice')) {

    function formatRoomPrice($price)
    {
        return number_format(
            (float) $price,
            0,
            ',',
            '.'
        ) . 'đ';
    }

}

?>

<section class="room-list-section" id="room-list">

    <!-- =========================
         TIÊU ĐỀ DANH SÁCH
    ========================= -->



    <!-- =========================
         DANH SÁCH PHÒNG
    ========================= -->


    <div class="room-list-container">


        <!-- =========================
             LỖI TẢI DỮ LIỆU
        ========================= -->

        <?php if ($locationRequired ?? false): ?>

            <div class="room-list-empty" role="status">
                <h3>Xin hãy chọn địa điểm bạn muốn đến</h3>
            </div>

        <?php elseif ($searchError !== ''): ?>

            <div class="room-list-empty" role="status">
                <h3><?= htmlspecialchars($searchError, ENT_QUOTES, 'UTF-8') ?></h3>
            </div>

        <?php elseif ($roomLoadError): ?>

            <div class="room-list-empty">

                <h3>
                    Không thể tải danh sách phòng
                </h3>

                <p>
                    Đã xảy ra lỗi khi lấy dữ liệu.
                    Vui lòng thử lại sau.
                </p>

            </div>


        <!-- =========================
             KHÔNG TÌM THẤY PHÒNG
        ========================= -->

        <?php elseif (empty($rooms)): ?>

            <div class="room-list-empty">

                <h3>
                    Không tìm thấy phòng phù hợp
                </h3>

                <p>
                    Hiện chưa có phòng phù hợp
                    để hiển thị.
                </p>

            </div>


        <!-- =========================
             HIỂN THỊ DANH SÁCH PHÒNG
        ========================= -->

        <?php else: ?>

            <?php foreach ($rooms as $room): ?>

                <?php

                /* =========================
                   THÔNG TIN PHÒNG
                ========================= */

                $roomTier = $room['room_tier'];
                $roomName = $roomTier === '' ? 'Chưa phân hạng' : 'Hạng ' . $roomTier;
                $hasVariablePrice = $room['has_variable_price'];


                /* =========================
                   ẢNH ĐẠI DIỆN
                ========================= */

                $roomImage = (string) (
                    $room['image'] ?? ''
                );

                if ($roomImage === '') {

                    $roomImage =
                        'assets/images/default-room.jpg';

                }


                /* =========================
                   GIÁ PHÒNG
                ========================= */

                $originalPrice = max(
                    0,
                    (float) (
                        $room['price_per_night'] ?? 0
                    )
                );

                $discount = max(
                    0,
                    min(
                        100,
                        (float) (
                            $room['discount_percent'] ?? 0
                        )
                    )
                );


                /* =========================
                   GIÁ SAU GIẢM
                ========================= */

                $finalPrice = $originalPrice
                    * (1 - $discount / 100);


                /* =========================
                   TỔNG TIỀN PHÒNG
                ========================= */

                $totalPrice = $finalPrice
                    * $numberOfNights;


                /* =========================
                   ĐƯỜNG DẪN XEM CHI TIẾT
                ========================= */

                $detailParams = ['tier' => $roomTier] + array_intersect_key(
                    $roomPageParams,
                    array_flip(['province', 'room_size', 'floor', 'balcony', 'discount', 'sort', 'check_in', 'check_out'])
                );

                $detailUrl = 'room-detail.php?' .
                    http_build_query($detailParams);

                ?>


                <!-- =========================
                     CARD PHÒNG
                ========================= -->

                <article class="room-card">


                    <!-- =========================
                         1. ẢNH PHÒNG
                    ========================= -->

                    <div class="room-card-image">

                        <img
                            src="<?= htmlspecialchars(
                                $roomImage,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            alt="<?= htmlspecialchars(
                                $roomName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            loading="lazy"
                        >

                    </div>


                    <!-- =========================
                         2. THÔNG TIN PHÒNG
                    ========================= -->

                    <div class="room-card-info">


                        <!-- TÊN PHÒNG -->

                        <h3 class="room-card-title">

                            <?= htmlspecialchars(
                                $roomName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </h3>


                        <p class="room-card-type">
                            Còn <?= count($room['available_rooms']) ?> phòng trống
                        </p>

                        <h4 class="room-card-info-title">Thông tin phòng</h4>
                        <div class="room-card-details">
                            <?php
                            $infoRooms = $room['available_rooms'];
                            $infoProvince = $province;
                            $infoFloor = $floor;
                            $infoRoomType = $roomSize;
                            include __DIR__ . '/room-tier-info.php';
                            ?>
                        </div>

                    </div>


                    <!-- =========================
                         3. GIÁ PHÒNG
                    ========================= -->

                    <div class="room-card-price">


                        <!-- =========================
                             GIẢM GIÁ
                        ========================= -->

                        <?php if ($discount > 0 && $room['same_discount']): ?>

                            <span class="room-discount">

                                Giảm <?= $discount + 0 ?>%

                            </span>


                            <!-- GIÁ GỐC -->

                            <span class="room-original-price">

                                <?= formatRoomPrice(
                                    $originalPrice
                                ) ?>

                            </span>

                        <?php endif; ?>


                        <!-- =========================
                             GIÁ MỖI ĐÊM
                        ========================= -->

                        <div class="room-night-price">

                            <strong>

                                <?= $hasVariablePrice ? 'Từ ' : '' ?><?= formatRoomPrice(
                                    $finalPrice
                                ) ?>

                            </strong>

                            <span>
                                / đêm
                            </span>

                        </div>


                        <!-- =========================
                             TỔNG TIỀN
                        ========================= -->

                        <div class="room-total-price">

                            <?php if ($numberOfNights > 0): ?>

                                <p>

                                    Tổng tiền phòng
                                    (<?= $numberOfNights ?> đêm)

                                </p>

                                <strong>

                                    <?= $hasVariablePrice ? 'Từ ' : '' ?><?= formatRoomPrice(
                                        $totalPrice
                                    ) ?>

                                </strong>

                            <?php else: ?>

                                <p>
                                    Chọn ngày lưu trú để
                                    xem tổng tiền
                                </p>

                            <?php endif; ?>

                        </div>


                        <!-- =========================
                             XEM CHI TIẾT PHÒNG
                        ========================= -->

                        <a
                            href="<?= htmlspecialchars(
                                $detailUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            class="room-detail-button"
                        >

                            Xem chi tiết

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <?php if (!$roomLoadError && $totalRoomPages > 1): ?>
        <nav class="room-list-pagination" aria-label="Phân trang danh sách phòng">
            <?php if ($roomPage > 1): ?>
                <a href="<?= $roomPageUrl($roomPage - 1) ?>">&laquo; Trước</a>
            <?php endif; ?>

            <?php
                $firstRoomPage = max(1, $roomPage - 2);
                $lastRoomPage = min($totalRoomPages, $firstRoomPage + 4);
                $firstRoomPage = max(1, $lastRoomPage - 4);
            ?>
            <?php if ($firstRoomPage > 1): ?>
                <a href="<?= $roomPageUrl(1) ?>" aria-label="Trang 1">1</a>
                <?php if ($firstRoomPage > 2): ?><span aria-hidden="true">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($page = $firstRoomPage; $page <= $lastRoomPage; $page++): ?>
                <?php if ($page === $roomPage): ?>
                    <span class="is-current" aria-current="page" aria-label="Trang <?= $page ?>"><?= $page ?></span>
                <?php else: ?>
                    <a href="<?= $roomPageUrl($page) ?>" aria-label="Trang <?= $page ?>"><?= $page ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($lastRoomPage < $totalRoomPages): ?>
                <?php if ($lastRoomPage < $totalRoomPages - 1): ?><span aria-hidden="true">…</span><?php endif; ?>
                <a href="<?= $roomPageUrl($totalRoomPages) ?>" aria-label="Trang <?= $totalRoomPages ?>"><?= $totalRoomPages ?></a>
            <?php endif; ?>

            <?php if ($roomPage < $totalRoomPages): ?>
                <a href="<?= $roomPageUrl($roomPage + 1) ?>">Sau &raquo;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
