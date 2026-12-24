
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Hỗ trợ | NTTH Hotel</title>

    <link rel="stylesheet" href="assets/css/design-system.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/design-system.css') ?>">
    <link
        rel="stylesheet"
        href="assets/css/header.css"
    >
    <link
    rel="stylesheet"
    href="assets/css/login-modal.css"
    >
    <link
    rel="stylesheet"
    href="assets/css/register-modal.css"
    >
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Allura&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/site-footer.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/site-footer.css') ?>">
</head>

<body>

    <?php
        include __DIR__ . '/../includes/header.php';
    ?>

    <main class="hotel-info">
        <h1>Hỗ trợ khách hàng</h1>
        <section id="faq">
            <h2>Câu hỏi thường gặp (FAQ)</h2>
            <details>
                <summary>Làm sao để xem phòng trống theo địa điểm?</summary>
                <p>Vào <a href="rooms.php">Đặt phòng</a> và chọn địa điểm. Chọn thêm ngày nhận và trả phòng để xem kết quả theo kỳ lưu trú.</p>
            </details>
            <details>
                <summary>Tôi có thể hủy đơn đặt phòng ở đâu?</summary>
                <p>Đăng nhập và mở <a href="my-bookings.php">Lịch sử đặt phòng</a>. Chọn Hủy đặt phòng nếu đơn còn đủ điều kiện.</p>
            </details>
            <details>
                <summary>Tôi thanh toán bằng cách nào?</summary>
                <p>Website hiện hỗ trợ đặt phòng và thanh toán tại khách sạn. Vui lòng hỏi cơ sở về thẻ hoặc chuyển khoản QR trước khi thanh toán.</p>
            </details>
        </section>
    </main>

    <?php
    include __DIR__ . '/../includes/auth-modals.php';
?>


    <script src="assets/js/header.js"></script>
    <script src="assets/js/login-modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/login-modal.js') ?>"></script>
<script src="assets/js/register-modal.js"></script>
<?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>

</html>
