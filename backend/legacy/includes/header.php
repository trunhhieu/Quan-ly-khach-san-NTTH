<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================
   LOGOUT
========================= */

if (isset($_GET["logout"])) {

    $_SESSION = [];

    session_destroy();

    header("Location: home.html");
    exit;
}


/* =========================
   USER SESSION
========================= */

$isLoggedIn = isset($_SESSION["user_id"]);

$headerDisplayName = (string) ($_SESSION["username"] ?? "");
$headerAvatar = 'assets/images/userimange/avata.jpg';

if ($isLoggedIn) {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';

    $identityQuery = $pdo->prepare('SELECT DisplayName, AvatarPath FROM users WHERE Id = ?');
    $identityQuery->execute([$_SESSION["user_id"]]);
    $headerIdentity = $identityQuery->fetch(PDO::FETCH_ASSOC);

    $storedDisplayName = trim((string) ($headerIdentity['DisplayName'] ?? ''));
    if ($storedDisplayName !== '') {
        $headerDisplayName = $storedDisplayName;
    }

    $storedAvatar = (string) ($headerIdentity['AvatarPath'] ?? '');
    if (
        preg_match('~\Aassets/images/(?:[a-z0-9_-]+/)*[a-z0-9_-][a-z0-9._-]*\.(?:jpe?g|png|webp|gif|avif)\z~i', $storedAvatar)
        && is_file(dirname(__DIR__, 3) . '/frontend/' . $storedAvatar)
    ) {
        $headerAvatar = $storedAvatar;
    }
}


/* =========================
   CURRENT PAGE
========================= */

$currentPage =
    basename($_SERVER["PHP_SELF"]);

?>

<header class="main-header" id="page-top" tabindex="-1">

    <div class="header-container">

        <!-- Logo -->
        <a
            href="home.html"
            class="logo"
        >
            NTTH
        </a>


        <!-- Navigation -->
        <nav class="main-nav" aria-label="Điều hướng chính">

            <a
                href="home.html"
                class="<?= in_array($currentPage, ['home.php', 'index.php'], true)
                    ? 'active'
                    : '' ?>"
            >
                Trang chủ
            </a>


            <a
                href="rooms.php"
                class="<?= in_array($currentPage, ['rooms.php', 'room-detail.php', 'booking.php'], true)
                    ? 'active'
                    : '' ?>"
            >
                Đặt phòng
            </a>


            <a
                href="services.php"
                class="<?= $currentPage === 'services.php'
                    ? 'active'
                    : '' ?>"
            >
                Dịch vụ
            </a>


            <?php if ($isLoggedIn || isset($_SESSION['employee_id'])): ?>
                <a href="lookup">
                    Tra cứu đơn
                </a>
            <?php endif; ?>


            <a
                href="policies.php"
                class="<?= $currentPage === 'policies.php'
                    ? 'active'
                    : '' ?>"
            >
                Chính sách
            </a>


            <a
                href="support.php"
                class="<?= $currentPage === 'support.php'
                    ? 'active'
                    : '' ?>"
            >
                Hỗ trợ
            </a>

        </nav>


        <!-- Account -->
        <div class="account-area">

            <?php if (!$isLoggedIn): ?>

                <img
                    src="<?= htmlspecialchars($headerAvatar, ENT_QUOTES, 'UTF-8') ?>"
                    alt=""
                    class="avatar"
                >

                <div class="auth-links">

                    <a
                        href="#"
                        id="openLoginModal"
                    >
                        Đăng nhập
                    </a>

                    <span>/</span>

                    <a
                        href="#"
                        id="openRegisterModal"
                    >
                        Đăng ký
                    </a>

                </div>

            <?php else: ?>

                <div class="user-menu">

                    <button
                        class="user-button"
                        id="userButton"
                        type="button"
                    >

                        <img
                            src="<?= htmlspecialchars($headerAvatar, ENT_QUOTES, 'UTF-8') ?>"
                            alt=""
                            class="avatar"
                        >

                        <span class="user-display-name" title="<?= htmlspecialchars($headerDisplayName, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($headerDisplayName, ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <span class="arrow">
                            ▼
                        </span>

                    </button>


                    <div
                        class="user-dropdown"
                        id="userDropdown"
                    >

                        <a href="profile.php">
                            Hồ sơ cá nhân
                        </a>

                        <a href="my-bookings.php">
                            Lịch sử đặt phòng
                        </a>

                        <a href="change-password.php">
                            Thông báo
                        </a>

                        <div class="dropdown-line"></div>

                        <form action="logout" method="post">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="logout-link">Đăng xuất</button>
                        </form>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</header>
