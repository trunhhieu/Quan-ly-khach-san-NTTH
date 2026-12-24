
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Chính sách | NTTH Hotel</title>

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
        <h1>Chính sách đặt phòng</h1>
        <section id="nhan-tra-phong">
            <h2>Quy định nhận &amp; trả phòng</h2>
            <p>Từ 12 giờ trưa theo giờ Việt Nam, ngày nhận phòng sớm nhất có thể đặt là ngày mai. Ngày trả phòng phải sau ngày nhận phòng ít nhất một ngày. Vui lòng liên hệ cơ sở để xác nhận giờ nhận và trả phòng.</p>
        </section>
        <section id="huy-doi-lich">
            <h2>Chính sách hủy &amp; đổi lịch đặt phòng</h2>
            <p>Vào <a href="my-bookings.php">Lịch sử đặt phòng</a> để hủy các đơn còn đủ điều kiện. Nếu muốn đổi lịch hoặc cần hỗ trợ sau khi đã nhận phòng, vui lòng <a href="support.php">liên hệ bộ phận hỗ trợ</a>.</p>
        </section>
        <section id="bao-mat">
            <h2>Chính sách bảo mật thông tin</h2>
            <p>Thông tin tài khoản và liên hệ được dùng để xác minh tài khoản, xử lý đặt phòng và hỗ trợ khách hàng. Bạn có thể xem hoặc cập nhật thông tin trong <a href="profile.php">Thông tin cá nhân</a>.</p>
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
