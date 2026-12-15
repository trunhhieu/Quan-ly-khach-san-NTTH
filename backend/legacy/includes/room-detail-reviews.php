
<?php
/* =========================
   LẤY NGÀY LƯU TRÚ
========================= */

$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';

$checkIn = is_string($checkIn)
    ? $checkIn
    : '';

$checkOut = is_string($checkOut)
    ? $checkOut
    : '';
/* =========================================
   ROOM DETAIL REVIEWS - NTTH HOTEL
   HIỂN THỊ VÀ PHÂN TRANG ĐÁNH GIÁ
========================================= */


/* =========================
   KHỞI TẠO
========================= */

$reviews = [];

$reviewLoadError = false;

$totalReviews = 0;

$averageRating = 0;

$reviewsPerPage = 5;

$totalPages = 1;


/* =========================
   LẤY TRANG HIỆN TẠI
========================= */

$currentPage = filter_input(
    INPUT_GET,
    'review_page',
    FILTER_VALIDATE_INT
);

if (!$currentPage || $currentPage < 1) {
    $currentPage = 1;
}


/* =========================
   HÀM HIỂN THỊ SỐ SAO
========================= */

if (!function_exists('renderRoomRatingStars')) {

    function renderRoomRatingStars($rating)
    {
        $rating = max(
            0,
            min(5, (int) $rating)
        );

        return str_repeat('★', $rating)
            . str_repeat('☆', 5 - $rating);
    }

}


/* =========================
   HÀM ĐỊNH DẠNG NGÀY
========================= */

if (!function_exists('formatRoomReviewDate')) {

    function formatRoomReviewDate($value)
    {
        if (empty($value)) {
            return '';
        }

        try {

            return (new DateTimeImmutable($value))
                ->format('d/m/Y');

        } catch (Exception $e) {

            return '';

        }
    }

}


/* =========================
   TRUY VẤN DATABASE
========================= */

try {
    $reviewRooms = $isTierDetail ? array_unique(array_column($availableTierRooms, 'RoomNumber')) : [$roomNumber];
    $reviewParams = [];
    foreach (array_values($reviewRooms) as $index => $number) {
        $reviewParams['room_' . $index] = $number;
    }
    $reviewRoomList = $reviewParams === [] ? 'NULL' : ':' . implode(', :', array_keys($reviewParams));

    /* =========================
       1. TỔNG SỐ ĐÁNH GIÁ
          VÀ ĐIỂM TRUNG BÌNH
    ========================= */

    $summarySql = "
        SELECT
            COUNT(*) AS TotalReviews,
            AVG(Rating) AS AverageRating
        FROM reviews
        WHERE RoomNumber IN ($reviewRoomList)
    ";

    $summaryStmt = $pdo->prepare($summarySql);

    $summaryStmt->execute($reviewParams);

    $summary = $summaryStmt->fetch(
        PDO::FETCH_ASSOC
    );


    $totalReviews = (int) (
        $summary['TotalReviews'] ?? 0
    );

    $averageRating = round(
        (float) (
            $summary['AverageRating'] ?? 0
        ),
        1
    );


    /* =========================
       2. TÍNH SỐ TRANG
    ========================= */

    $totalPages = max(
        1,
        (int) ceil(
            $totalReviews / $reviewsPerPage
        )
    );


    /* =========================
       3. GIỚI HẠN TRANG
    ========================= */

    if ($currentPage > $totalPages) {
        $currentPage = $totalPages;
    }


    /* =========================
       4. TÍNH OFFSET
    ========================= */

    $offset = ($currentPage - 1)
        * $reviewsPerPage;


    /* =========================
       5. LẤY 5 ĐÁNH GIÁ
          CHO TRANG HIỆN TẠI
    ========================= */

    $reviewsSql = "
        SELECT
            v.Id,
            COALESCE(NULLIF(TRIM(u.DisplayName), ''), v.Username) AS DisplayName,
            v.RoomNumber,
            v.Rating,
            v.Comment,
            v.CreatedAt

        FROM reviews v
        LEFT JOIN users u ON u.Username = v.Username

        WHERE v.RoomNumber IN ($reviewRoomList)

        ORDER BY
            v.CreatedAt DESC,
            v.Id DESC

        LIMIT :limit
        OFFSET :offset
    ";

    $reviewsStmt = $pdo->prepare(
        $reviewsSql
    );

    foreach ($reviewParams as $key => $number) {
        $reviewsStmt->bindValue(':' . $key, $number, PDO::PARAM_STR);
    }

    $reviewsStmt->bindValue(
        ':limit',
        $reviewsPerPage,
        PDO::PARAM_INT
    );

    $reviewsStmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $reviewsStmt->execute();

    $reviews = $reviewsStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


} catch (PDOException $e) {

    error_log(
        'Lỗi tải đánh giá phòng: ' .
        $e->getMessage()
    );

    $reviewLoadError = true;

}


/* =========================
   TẠO LINK PHÂN TRANG
========================= */

if (!function_exists('buildReviewPageUrl')) {

    function buildReviewPageUrl(
        $page,
        $params,
        $checkIn,
        $checkOut
    ) {

        // Giữ lại ngày nhận phòng
        if (
            is_string($checkIn) &&
            $checkIn !== ''
        ) {
            $params['check_in'] = $checkIn;
        }

        // Giữ lại ngày trả phòng
        if (
            is_string($checkOut) &&
            $checkOut !== ''
        ) {
            $params['check_out'] = $checkOut;
        }

        // Trang đánh giá
        $params['review_page'] = (int) $page;

        return 'room-detail.php?' .
            http_build_query($params) .
            '#room-reviews';
    }

}

?>

<!-- =========================================
     ĐÁNH GIÁ KHÁCH HÀNG
========================================= -->

<section
    class="room-detail-reviews-section"
    id="room-reviews"
>

    <h2>Đánh giá khách hàng</h2>


    <!-- =========================
         LỖI DATABASE
    ========================= -->

    <?php if ($reviewLoadError): ?>

        <p>
            Không thể tải đánh giá khách hàng.
            Vui lòng thử lại sau.
        </p>


    <!-- =========================
         CHƯA CÓ ĐÁNH GIÁ
    ========================= -->

    <?php elseif ($totalReviews === 0): ?>

        <p>
            <?= $isTierDetail ? 'Chưa có đánh giá cho các phòng phù hợp' : 'Phòng này hiện chưa có đánh giá' ?>
            từ khách hàng.
        </p>


    <!-- =========================
         CÓ ĐÁNH GIÁ
    ========================= -->

    <?php else: ?>


        <!-- =========================
             1. THỐNG KÊ ĐÁNH GIÁ
        ========================= -->

        <div class="room-reviews-summary">

            <div class="room-rating-score">

                <?= number_format(
                    $averageRating,
                    1,
                    ',',
                    '.'
                ) ?> / 5

            </div>

            <div>

                <div class="room-rating-stars">

                    <?= renderRoomRatingStars(
                        round($averageRating)
                    ) ?>

                </div>

                <p>
                    <?= $totalReviews ?> đánh giá
                </p>

            </div>

        </div>


        <!-- =========================
             2. THÔNG TIN PHÂN TRANG
        ========================= -->

        <div class="room-review-list-header">

            <h3>
                Nhận xét của khách hàng
            </h3>

            <span>
                Trang <?= $currentPage ?>
                / <?= $totalPages ?>
            </span>

        </div>


        <!-- =========================
             3. DANH SÁCH ĐÁNH GIÁ
        ========================= -->

        <div class="room-review-list">

            <?php foreach ($reviews as $review): ?>

                <?php

                $reviewDisplayName = (string) (
                    $review['DisplayName'] ?? ''
                );

                $reviewRating = max(
                    0,
                    min(
                        5,
                        (int) (
                            $review['Rating'] ?? 0
                        )
                    )
                );

                $reviewComment = (string) (
                    $review['Comment'] ?? ''
                );

                $reviewDate = formatRoomReviewDate(
                    $review['CreatedAt'] ?? ''
                );

                ?>

                <article class="room-review-card">


                    <!-- TÊN KHÁCH HÀNG -->

                    <div class="room-review-header">

                        <div>

                            <div class="room-review-author">

                                <?= htmlspecialchars(
                                    $reviewDisplayName,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </div>


                            <!-- SỐ SAO -->

                            <div class="room-rating-stars">

                                <?= renderRoomRatingStars(
                                    $reviewRating
                                ) ?>

                            </div>

                        </div>


                        <!-- NGÀY ĐÁNH GIÁ -->

                        <span class="room-review-date">

                            <?= htmlspecialchars(
                                $reviewDate,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </span>

                    </div>


                    <!-- NỘI DUNG BÌNH LUẬN -->

                    <?php if ($reviewComment !== ''): ?>

                        <p class="room-review-comment">

                            <?= nl2br(
                                htmlspecialchars(
                                    $reviewComment,
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                            ) ?>

                        </p>

                    <?php endif; ?>


                </article>

            <?php endforeach; ?>

        </div>


        <!-- =========================
             4. PHÂN TRANG
        ========================= -->

        <?php if ($totalPages > 1): ?>

            <nav
                class="room-review-pagination"
                aria-label="Phân trang đánh giá"
            >


                <!-- TRANG TRƯỚC -->

                <?php if ($currentPage > 1): ?>

                    <a
                        class="review-page-btn review-page-prev"
                        href="<?= htmlspecialchars(
                            buildReviewPageUrl(
                                $currentPage - 1,
                                $detailParams,
                                $checkIn,
                                $checkOut
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                        &laquo; Trước
                    </a>

                <?php endif; ?>


                <!-- DANH SÁCH SỐ TRANG -->

                <?php

                /*
                    Chỉ hiện tối đa 5 số trang
                    quanh trang hiện tại.
                */

                $startPage = max(
                    1,
                    $currentPage - 2
                );

                $endPage = min(
                    $totalPages,
                    $startPage + 4
                );

                $startPage = max(
                    1,
                    $endPage - 4
                );

                ?>


                <?php if ($startPage > 1): ?>

                    <a
                        class="review-page-btn"
                        href="<?= htmlspecialchars(
                            buildReviewPageUrl(
                                1,
                                $detailParams,
                                $checkIn,
                                $checkOut
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                        1
                    </a>

                    <?php if ($startPage > 2): ?>

                        <span class="review-page-dots">
                            ...
                        </span>

                    <?php endif; ?>

                <?php endif; ?>


                <?php for (
                    $page = $startPage;
                    $page <= $endPage;
                    $page++
                ): ?>

                    <a
                        class="review-page-btn
                        <?= $page === $currentPage
                            ? 'active'
                            : '' ?>"
                        href="<?= htmlspecialchars(
                            buildReviewPageUrl(
                                $page,
                                $detailParams,
                                $checkIn,
                                $checkOut
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $page === $currentPage
                            ? 'aria-current="page"'
                            : '' ?>
                    >
                        <?= $page ?>
                    </a>

                <?php endfor; ?>


                <?php if ($endPage < $totalPages): ?>

                    <?php if ($endPage < $totalPages - 1): ?>

                        <span class="review-page-dots">
                            ...
                        </span>

                    <?php endif; ?>

                    <a
                        class="review-page-btn"
                        href="<?= htmlspecialchars(
                            buildReviewPageUrl(
                                $totalPages,
                                $detailParams,
                                $checkIn,
                                $checkOut
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                        <?= $totalPages ?>
                    </a>

                <?php endif; ?>


                <!-- TRANG TIẾP -->

                <?php if ($currentPage < $totalPages): ?>

                    <a
                        class="review-page-btn review-page-next"
                        href="<?= htmlspecialchars(
                            buildReviewPageUrl(
                                $currentPage + 1,
                                $detailParams,
                                $checkIn,
                                $checkOut
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >
                        Tiếp &raquo;
                    </a>

                <?php endif; ?>


            </nav>

        <?php endif; ?>


        <!-- =========================
             5. TỔNG SỐ ĐÁNH GIÁ
        ========================= -->

        <p class="room-review-page-info">

            Hiển thị

            <?= count($reviews) ?>

            trong tổng số

            <?= $totalReviews ?>

            đánh giá.

        </p>


    <?php endif; ?>

</section>
