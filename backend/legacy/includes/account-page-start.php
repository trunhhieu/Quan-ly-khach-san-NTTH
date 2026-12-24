<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= accountEscape($pageTitle) ?> | NTTH Hotel</title>
    <link rel="stylesheet" href="assets/css/design-system.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/design-system.css') ?>">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/login-modal.css">
    <link rel="stylesheet" href="assets/css/register-modal.css">
    <link rel="stylesheet" href="assets/css/account.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/account.css') ?>">
    <link rel="stylesheet" href="assets/css/account-figma.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/account-figma.css') ?>">
    <link rel="stylesheet" href="assets/css/auth-figma.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/auth-figma.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Allura&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="assets/css/site-footer.css?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/css/site-footer.css') ?>">
</head>
<body>
<?php require __DIR__ . '/header.php'; ?>
<?php require __DIR__ . '/auth-modals.php'; ?>
