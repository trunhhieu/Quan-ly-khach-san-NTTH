<?php
$diningMenu = [
    ['Phở bò', 'Bánh phở, thịt bò và rau thơm.'],
    ['Bánh mì trứng ốp la', 'Bánh mì giòn ăn kèm trứng và rau tươi.'],
    ['Trái cây theo mùa', 'Trái cây tươi thay đổi theo ngày.'],
    ['Cơm gà nướng', 'Gà nướng ăn kèm cơm và rau củ.'],
    ['Cá kho tộ', 'Cá kho đậm vị dùng cùng cơm trắng.'],
    ['Canh rau theo mùa', 'Canh nấu từ rau theo mùa.'],
    ['Bò sốt tiêu đen', 'Thịt bò với sốt tiêu đen và rau củ.'],
    ['Cá hấp gừng', 'Cá hấp cùng gừng và hành lá.'],
    ['Rau củ xào', 'Rau củ theo mùa xào tỏi.'],
];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dịch vụ | NTTH Hotel</title>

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
    <link rel="stylesheet" href="assets/css/dining.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/dining.css') ?>">
</head>

<body>

    <?php
        include __DIR__ . '/../includes/header.php';
    ?>

    <main class="services-page">
        <h1>Dịch vụ</h1>
        <details class="service-disclosure">
            <summary>Dịch vụ ăn uống</summary>
            <section class="service-content" id="thuc-don" aria-labelledby="dining-menu-title">
                <h2 id="dining-menu-title">Thực đơn</h2>
                <ul class="dining-menu-grid">
                    <?php foreach ($diningMenu as [$dish, $description]): ?>
                        <li>
                            <h3><?= htmlspecialchars($dish, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </details>
        <details class="service-disclosure">
            <summary>Dịch vụ giặt quần áo</summary>
            <section class="service-content" id="giat-quan-ao" aria-labelledby="laundry-rules-title">
                <h2 id="laundry-rules-title">Quy định giặt quần áo</h2>
                <ol class="laundry-rules">
                    <li><strong>Gửi đồ tại lễ tân.</strong> Cho nhân viên biết số phòng, số lượng quần áo và yêu cầu giặt riêng nếu có.</li>
                    <li><strong>Kiểm tra túi áo, túi quần.</strong> Lấy hết tiền, giấy tờ, thiết bị điện tử và đồ cá nhân trước khi giao.</li>
                    <li><strong>Báo trước về đồ cần chăm sóc riêng.</strong> Cho nhân viên biết nếu đồ dễ phai màu, có vết bẩn đặc biệt hoặc có nhãn yêu cầu giặt tay hay giặt khô. Nhân viên sẽ xác nhận món đồ có thể nhận giặt.</li>
                    <li><strong>Xác nhận phí và thời gian trả đồ.</strong> Lễ tân báo giá và giờ trả dự kiến trước khi nhận. Nếu cần lấy gấp hoặc sắp trả phòng, hãy báo thời điểm cần nhận để lễ tân kiểm tra khả năng phục vụ.</li>
                    <li><strong>Kiểm tra khi nhận lại.</strong> Đối chiếu số lượng và tình trạng quần áo. Báo ngay cho lễ tân nếu thiếu đồ hoặc có vấn đề cần xử lý.</li>
                </ol>
            </section>
        </details>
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
