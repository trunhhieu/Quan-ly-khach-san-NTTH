<?php require __DIR__ . '/site-footer.php'; ?>
    <script src="assets/js/header.js"></script>
    <script src="assets/js/login-modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/frontend/assets/js/login-modal.js') ?>"></script>
    <script src="assets/js/register-modal.js"></script>
    <script>
        document.querySelector("[data-account-login]")?.addEventListener("click", function () {
            document.getElementById("openLoginModal")?.click();
        });
    </script>
</body>
</html>
