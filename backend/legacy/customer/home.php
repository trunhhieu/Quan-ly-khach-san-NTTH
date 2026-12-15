<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grand Hotel</title>
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/home-slider.css">
    <link rel="stylesheet" href="assets/css/room-search.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/login-modal.css">
    <link rel="stylesheet" href="assets/css/register-modal.css">
    <link rel="stylesheet" href="assets/css/site-footer.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Allura&display=swap" rel="stylesheet">
</head>
<body class="hotel-home">
<?php include __DIR__ . '/../includes/header.php'; ?>
<main>
    <?php include __DIR__ . '/../includes/home-slider.php'; ?>
    <div class="home-room-search"><?php include __DIR__ . '/../includes/room-search.php'; ?></div>
    <?php include __DIR__ . '/../includes/home-featured-rooms.php'; ?>
</main>
<?php include __DIR__ . '/../includes/auth-modals.php'; ?>
<script src="assets/js/header.js"></script>
<script src="assets/js/login-modal.js"></script>
<script src="assets/js/register-modal.js"></script>
<script src="assets/js/home-slider.js"></script>
<script src="assets/js/room-search.js"></script>
<script src="assets/js/room-booking-calendar.js"></script>
<?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>
</html>
