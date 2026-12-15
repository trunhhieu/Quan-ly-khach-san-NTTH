<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/account-contact.php';
require_once __DIR__ . '/../includes/profile-avatar.php';

$isLoggedIn = isset($_SESSION['user_id']);
if ($isLoggedIn) {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
}
$headerAvatar = 'assets/images/userimange/avata.jpg';

$profileSection = $_GET['section'] ?? 'personal';
$profileSection = is_string($profileSection) && $profileSection === 'password'
    ? 'password'
    : 'personal';
$pageTitle = 'Hồ sơ cá nhân';
require __DIR__ . '/../includes/account-page-start.php';
$profileUser = null;
if ($isLoggedIn) {
    $profileQuery = $pdo->prepare('SELECT DisplayName, Email, Phone FROM users WHERE Id = ?');
    $profileQuery->execute([$_SESSION['user_id']]);
    $profileUser = $profileQuery->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<main class="account-page account-profile">
    <div class="profile-layout">
        <aside class="profile-sidebar">
            <p class="profile-sidebar-label">TÀI KHOẢN</p>
            <nav aria-label="Hồ sơ cá nhân">
                <a href="profile.php" data-profile-section="personal" class="profile-nav-link<?= $profileSection === 'personal' ? ' is-active' : '' ?>"
                    <?= $profileSection === 'personal' ? 'aria-current="page"' : '' ?>>
                    <svg class="profile-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
                    <span>Thông tin cá nhân</span>
                    <span class="profile-nav-arrow" aria-hidden="true">›</span>
                </a>
                <a href="profile.php?section=password" data-profile-section="password" class="profile-nav-link<?= $profileSection === 'password' ? ' is-active' : '' ?>"
                    <?= $profileSection === 'password' ? 'aria-current="page"' : '' ?>>
                    <svg class="profile-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/><path d="M12 15v2"/></svg>
                    <span>Mật khẩu</span>
                    <span class="profile-nav-arrow" aria-hidden="true">›</span>
                </a>
            </nav>
        </aside>
        <section class="profile-content" aria-label="<?= $profileSection === 'password' ? 'Mật khẩu' : 'Thông tin cá nhân' ?>">
            <header class="profile-content-heading">
                <h1 id="profileSectionTitle"><?= $profileSection === 'password' ? 'Mật khẩu' : 'Thông tin cá nhân' ?></h1>
            </header>
            <div class="profile-content-body" id="profilePersonalContent"<?= $profileSection === 'password' ? ' hidden' : '' ?>>
                <div class="profile-avatar-editor">
                    <img class="profile-avatar" id="profileAvatar" src="<?= accountEscape($headerAvatar) ?>" alt="Ảnh đại diện" width="160" height="160">
                    <?php if ($isLoggedIn): ?>
                        <form id="profileAvatarForm" action="profile.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
                            <input type="file" name="avatar" id="profileAvatarInput" accept="image/jpeg,image/png,image/webp" hidden>
                            <button type="button" class="profile-avatar-change" id="profileAvatarChange">Thay đổi</button>
                        </form>
                    <?php else: ?>
                        <p class="profile-avatar-hint">Vui lòng <button type="button" class="profile-avatar-change" data-account-login>đăng nhập</button> để thay đổi ảnh đại diện.</p>
                    <?php endif; ?>
                    <p class="profile-avatar-message" id="profileAvatarMessage" role="status" aria-live="polite"></p>
                </div>
                <?php if ($profileUser): ?>
                    <div class="profile-details">
                        <?php foreach (['displayname' => ['Tên người dùng', 'DisplayName'], 'email' => ['Email', 'Email'], 'phone' => ['Số điện thoại', 'Phone']] as $field => [$label, $column]): ?>
                            <div class="profile-detail-row">
                                <div class="profile-detail-info">
                                    <p class="profile-detail-label"><?= accountEscape($label) ?></p>
                                    <p class="profile-detail-value" data-profile-value="<?= $field ?>" data-value="<?= accountEscape((string) ($profileUser[$column] ?? '')) ?>"><?= accountEscape((string) ($profileUser[$column] ?? '') ?: 'Chưa cập nhật') ?></p>
                                </div>
                                <button type="button" class="profile-avatar-change" data-profile-edit="<?= $field ?>" aria-label="<?= accountEscape('Thay đổi ' . $label) ?>">Thay đổi</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <dialog id="profileEditDialog" class="profile-edit-dialog" aria-labelledby="profileEditTitle">
                        <div class="profile-edit-heading">
                            <h2 id="profileEditTitle">Thay đổi thông tin</h2>
                            <button type="button" id="profileEditClose" class="profile-edit-close" aria-label="Đóng">&times;</button>
                        </div>
                        <form id="profileEditForm" class="account-form" action="routes/profile.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
                            <input type="hidden" name="field" id="profileEditField">
                            <label for="profileEditValue" id="profileEditLabel">Thông tin mới</label>
                            <input id="profileEditValue" name="value" required aria-describedby="profileEditError">
                            <div id="profileEmailOtpSection" class="profile-email-otp" hidden>
                                <p id="profileEmailOtpNotice" class="profile-otp-notice" role="status"></p>
                                <label for="profileEmailOtp">Mã xác thực</label>
                                <input id="profileEmailOtp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="Nhập mã 6 chữ số" disabled>
                                <button type="button" id="profileEmailOtpResend" class="profile-avatar-change">Gửi lại mã</button>
                            </div>
                            <p id="profileEditError" class="profile-edit-error" role="alert"></p>
                            <button type="submit" id="profileEditConfirm" class="account-button">Xác nhận</button>
                        </form>
                    </dialog>
                <?php endif; ?>
            </div>
            <div class="profile-content-body" id="profilePasswordContent"<?= $profileSection !== 'password' ? ' hidden' : '' ?>>
                <?php if ($profileUser): ?>
                    <div class="profile-details">
                        <div class="profile-detail-row">
                            <div class="profile-detail-info">
                                <p class="profile-detail-label">Mật khẩu</p>
                                <p class="profile-detail-value" aria-label="Mật khẩu đã được ẩn">********</p>
                            </div>
                            <button type="button" class="profile-avatar-change" id="profilePasswordChange">Thay đổi</button>
                        </div>
                    </div>
                    <dialog id="profilePasswordDialog" class="profile-edit-dialog" aria-labelledby="profilePasswordTitle">
                        <div class="profile-edit-heading">
                            <h2 id="profilePasswordTitle">Thay đổi mật khẩu</h2>
                            <button type="button" id="profilePasswordClose" class="profile-edit-close" aria-label="Đóng">&times;</button>
                        </div>
                        <form id="profilePasswordForm" class="account-form" action="routes/change-password.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= accountEscape(accountFormToken()) ?>">
                            <label for="profileCurrentPassword">Mật khẩu cũ</label>
                            <input type="password" name="current_password" id="profileCurrentPassword" autocomplete="current-password" required aria-describedby="profilePasswordError">
                            <label for="profileNewPassword">Mật khẩu mới</label>
                            <input type="password" name="new_password" id="profileNewPassword" autocomplete="new-password" required aria-describedby="profilePasswordError">
                            <p id="profilePasswordError" class="profile-edit-error" role="alert"></p>
                            <button type="submit" id="profilePasswordConfirm" class="account-button">Xác nhận</button>
                        </form>
                    </dialog>
                <?php else: ?>
                    <p class="account-note">Vui lòng đăng nhập để thay đổi mật khẩu.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<script>
(() => {
    const links = document.querySelectorAll('[data-profile-section]');
    const content = document.querySelector('.profile-content');
    const sectionTitle = document.getElementById('profileSectionTitle');

    function selectSection(section) {
        document.getElementById('profilePersonalContent').hidden = section !== 'personal';
        document.getElementById('profilePasswordContent').hidden = section !== 'password';
        links.forEach(link => {
            const active = link.dataset.profileSection === section;
            link.classList.toggle('is-active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
            if (active) {
                const label = link.querySelector('span').textContent.trim();
                content.setAttribute('aria-label', label);
                sectionTitle.textContent = label;
            }
        });
    }

    links.forEach(link => link.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        selectSection(link.dataset.profileSection);
        const url = new URL(link.href);
        if (url.href !== window.location.href) window.history.pushState(null, '', url.href);
    }));

    window.addEventListener('popstate', () => {
        const section = new URL(window.location.href).searchParams.get('section');
        selectSection(section === 'password' ? 'password' : 'personal');
    });
})();
</script>
<script src="assets/js/profile-avatar.js"></script>
<script src="assets/js/profile-details.js"></script>
<script src="assets/js/profile-password.js"></script>
<?php require __DIR__ . '/../includes/account-page-end.php'; ?>
