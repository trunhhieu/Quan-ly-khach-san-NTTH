
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>NTTH Hotel</title>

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

<link href="https://fonts.googleapis.com/css2?family=Allura&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/site-footer.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/site-footer.css') ?>">
</head>

<body>

    <?php
        include __DIR__ . '/../includes/header.php';
    ?>


    <?php
    include __DIR__ . '/../includes/auth-modals.php';
?>


    <script src="assets/js/header.js"></script>
    <script src="assets/js/login-modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/login-modal.js') ?>"></script>
<script src="assets/js/register-modal.js"></script>
<?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>

</html>
