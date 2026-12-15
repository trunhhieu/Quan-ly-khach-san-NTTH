
<?php

/* =========================================
   ROOM DETAIL GALLERY - NTTH HOTEL
========================================= */

$roomImages = [];
$galleryError = '';

try {

    /* =========================
       ĐỌC CẤU TRÚC BẢNG
    ========================= */

    $columnStmt = $pdo->query(
        "SHOW COLUMNS FROM roomimages"
    );

    $columns = $columnStmt->fetchAll(
        PDO::FETCH_COLUMN
    );

    $columnMap = [];

    foreach ($columns as $column) {
        $columnMap[strtolower($column)] = $column;
    }

    /* =========================
       TÌM TÊN CỘT PHÙ HỢP
    ========================= */

    $findColumn = function (array $candidates)
        use ($columnMap) {

        foreach ($candidates as $candidate) {

            $key = strtolower($candidate);

            if (isset($columnMap[$key])) {
                return $columnMap[$key];
            }
        }

        return null;
    };

    $roomColumn = $findColumn([
        'RoomNumber',
        'RoomId'
    ]);
    $usesTierImages = isset($columnMap['address'], $columnMap['roomtier']);

    $imageColumn = $findColumn([
        'ImagePath',
        'ImageUrl',
        'ImageURL',
        'FilePath',
        'PhotoPath',
        'Image',
        'ImageName',
        'FileName',
        'Path',
        'Url'
    ]);

    $sortColumn = $findColumn([
        'SortOrder',
        'DisplayOrder',
        'Id'
    ]);

    if ((!$usesTierImages && !$roomColumn) || !$imageColumn) {

        throw new RuntimeException(
            'Không tìm thấy cột liên kết phòng hoặc đường dẫn ảnh.'
        );
    }

    /* =========================
       TRUY VẤN ẢNH THEO PHÒNG
    ========================= */

    // Tên cột lấy từ metadata của MySQL
    $imageField = '`' . $imageColumn . '`';

    $orderSql = $sortColumn
        ? ' ORDER BY i.`' . $sortColumn . '` ASC'
        : '';

    $roomValues = $isTierDetail ? array_values(array_unique(array_column($tierRooms, 'Id'))) : [$roomId];
    $placeholders = implode(', ', array_fill(0, count($roomValues), '?'));
    $imageJoin = $usesTierImages ? 'i.Address = r.Address AND i.RoomTier = r.RoomTier'
        : 'i.`' . $roomColumn . '` = r.' . (strtolower($roomColumn) === 'roomid' ? 'Id' : 'RoomNumber');
    $sql = "
        SELECT i.{$imageField} AS ImagePath
        FROM roomimages i
        WHERE EXISTS (SELECT 1 FROM rooms r WHERE r.Id IN ($placeholders) AND $imageJoin)
        {$orderSql}
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($roomValues);

    $results = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    foreach ($results as $result) {

        $path = trim(
            (string) ($result['ImagePath'] ?? '')
        );

        if ($path !== '') {
            $roomImages[] = $path;
        }
    }

} catch (Throwable $e) {

    error_log(
        'Lỗi tải ảnh phòng: ' . $e->getMessage()
    );

    $galleryError =
        'Không thể tải thư viện ảnh phòng.';
}


/* =========================
   THỐNG KÊ SỐ ẢNH
========================= */

$totalImages = count($roomImages);

?>

<?php if ($galleryError !== ''): ?>

    <p class="gallery-empty">
        <?= htmlspecialchars(
            $galleryError,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

<?php elseif ($totalImages === 0): ?>

    <p class="gallery-empty">
        <?= $isTierDetail ? 'Hạng này hiện chưa có hình ảnh.' : 'Phòng này hiện chưa có hình ảnh.' ?>
    </p>

<?php else: ?>

    <div class="room-detail-gallery">

        <!-- =========================
             ẢNH LỚN BÊN TRÁI
        ========================= -->

        <div class="gallery-main">

            <button
                type="button"
                class="gallery-image-button"
                data-gallery-index="0"
                data-image-url="<?= htmlspecialchars(
                    $roomImages[0],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                aria-label="Xem ảnh phòng số 1"
            >

                <img
                    src="<?= htmlspecialchars(
                        $roomImages[0],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    alt="Ảnh chính của <?= htmlspecialchars(
                        $roomTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </button>

        </div>


        <!-- =========================
             6 ẢNH NHỎ BÊN PHẢI
        ========================= -->

        <div class="gallery-side">

            <?php
                $visibleSideImages = min(
                    6,
                    $totalImages - 1
                );
            ?>

            <?php for (
                $i = 1;
                $i <= $visibleSideImages;
                $i++
            ): ?>

                <div
                    class="gallery-thumb <?= $i === 6
                        ? 'gallery-more'
                        : '' ?>"
                >

                    <button
                        type="button"
                        class="gallery-image-button"
                        data-gallery-index="<?= $i ?>"
                        data-image-url="<?= htmlspecialchars(
                            $roomImages[$i],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        aria-label="Xem ảnh phòng số <?= $i + 1 ?>"
                    >

                        <img
                            src="<?= htmlspecialchars(
                                $roomImages[$i],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            alt="Ảnh <?= $i + 1 ?> của <?= htmlspecialchars(
                                $roomTitle,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            loading="lazy"
                        >

                        <?php if ($i === 6): ?>

                            <span class="gallery-overlay">
                                Xem tất cả ảnh
                            </span>

                        <?php endif; ?>

                    </button>

                </div>

            <?php endfor; ?>

        </div>

    </div>


    <!-- =========================
         CÁC ẢNH CÒN LẠI
         DÙNG TRONG LIGHTBOX
    ========================= -->

    <div id="galleryExtraImages" hidden>

        <?php for (
            $i = 7;
            $i < $totalImages;
            $i++
        ): ?>

            <span
                data-gallery-index="<?= $i ?>"
                data-image-url="<?= htmlspecialchars(
                    $roomImages[$i],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            ></span>

        <?php endfor; ?>

    </div>


    <!-- =========================
         CỬA SỔ PHÓNG TO ẢNH
    ========================= -->

    <div
        class="room-gallery-lightbox"
        id="roomGalleryLightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Thư viện ảnh phòng"
        hidden
    >

        <button
            type="button"
            class="gallery-lightbox-close"
            id="galleryLightboxClose"
            aria-label="Đóng thư viện ảnh"
        >
            &times;
        </button>

        <button
            type="button"
            class="gallery-lightbox-prev"
            id="galleryLightboxPrev"
            aria-label="Ảnh trước"
        >
            &#10094;
        </button>

        <div class="gallery-lightbox-content">

            <img
                id="galleryLightboxImage"
                alt="Ảnh phòng được phóng to"
            >

            <p id="galleryLightboxCounter"></p>

        </div>

        <button
            type="button"
            class="gallery-lightbox-next"
            id="galleryLightboxNext"
            aria-label="Ảnh tiếp theo"
        >
            &#10095;
        </button>

    </div>

<?php endif; ?>
