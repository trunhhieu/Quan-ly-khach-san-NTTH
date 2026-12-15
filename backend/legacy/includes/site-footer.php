<?php
$footerProvinces = $provinceOptions ?? [];
if (!$footerProvinces) {
    require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
    try {
        $footerProvinces = $pdo->query("
            SELECT DISTINCT TRIM(SUBSTRING_INDEX(Address, ',', -1)) AS Province
            FROM rooms
            WHERE Status = 'Available' AND TRIM(SUBSTRING_INDEX(Address, ',', -1)) <> ''
            ORDER BY Province
        ")->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $error) {
        error_log('Footer branches: ' . $error->getMessage());
    }
}
?>
<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-grid">
            <section>
                <a class="site-footer-logo" href="home.php" aria-label="Trang chủ NTTH">NTTH</a>
                <p>NTTH Hotels &amp; Resorts là chuỗi khách sạn phục vụ khách du lịch và công tác tại nhiều tỉnh, thành phố.</p>
                <address class="site-footer-contact">
                    <span>Hotline đặt phòng (mẫu) · 1900 xxxx</span>
                    <a href="mailto:support@ntthhotel.vn">support@ntthhotel.vn</a>
                    <span>Giờ hỗ trợ · 24/7</span>
                </address>
            </section>

            <nav aria-labelledby="footer-branches">
                <h2 id="footer-branches">Hệ thống chi nhánh</h2>
                <ul class="site-footer-links">
                    <?php foreach ($footerProvinces as $footerProvince): ?>
                        <li><a href="rooms.php?province=<?= rawurlencode($footerProvince) ?>">Chi nhánh <?= htmlspecialchars($footerProvince, ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endforeach; ?>
                    <?php if (!$footerProvinces): ?>
                        <li><a href="rooms.php">Tìm phòng theo địa điểm</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <nav aria-labelledby="footer-help">
                <h2 id="footer-help">Chính sách &amp; Hỗ trợ</h2>
                <ul class="site-footer-links">
                    <li><a href="policies.php#nhan-tra-phong">Quy định nhận &amp; trả phòng</a></li>
                    <li><a href="policies.php#huy-doi-lich">Chính sách hủy &amp; đổi lịch đặt phòng</a></li>
                    <li><a href="policies.php#bao-mat">Chính sách bảo mật thông tin</a></li>
                    <li><a href="support.php#faq">Câu hỏi thường gặp (FAQ)</a></li>
                </ul>
            </nav>

            <section aria-labelledby="footer-social">
                <h2 id="footer-social">Kết nối với NTTH</h2>
                <ul class="site-footer-social">
                    <li><a href="https://www.facebook.com/search/top/?q=NTTH%20Hotels%20%26%20Resorts" aria-label="Tìm NTTH trên Facebook" title="Facebook">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 22v-9h3l.5-3H14V8c0-1 .4-2 2-2h2V3.3A17 17 0 0 0 15.3 3C12.6 3 11 4.7 11 7.8V10H8v3h3v9z"/></svg>
                    </a></li>
                    <li><a href="https://www.instagram.com/explore/search/keyword/?q=NTTH%20Hotels%20%26%20Resorts" aria-label="Tìm NTTH trên Instagram" title="Instagram">
                        <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7" fill="currentColor" stroke="none"/></svg>
                    </a></li>
                    <li><a href="https://www.youtube.com/results?search_query=NTTH+Hotels+%26+Resorts" aria-label="Tìm NTTH trên YouTube" title="YouTube">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" fill-rule="evenodd" d="M7 5h10a5 5 0 0 1 5 5v4a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5v-4a5 5 0 0 1 5-5Zm3 3v8l6-4z"/></svg>
                    </a></li>
                    <li><a href="https://www.tiktok.com/search?q=NTTH%20Hotels%20%26%20Resorts" aria-label="Tìm NTTH trên TikTok" title="TikTok">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 3h3c.3 2.4 1.6 3.8 4 4v3a8 8 0 0 1-4-1.4V16a5.5 5.5 0 1 1-5.5-5.5h.6v3h-.6A2.5 2.5 0 1 0 14 16z"/></svg>
                    </a></li>
                </ul>
                <h3>Phương thức thanh toán</h3>
                <p class="site-footer-payment-label">Thanh toán tại quầy</p>
                <p class="site-footer-payment-note">Hỏi chi nhánh về các phương thức sau</p>
                <ul class="site-footer-payment-options">
                    <li>Thẻ nội địa</li>
                    <li>Visa/Mastercard</li>
                    <li>Chuyển khoản QR</li>
                </ul>
            </section>
        </div>

        <div class="site-footer-bottom">
            <p>© 2026 NTTH Hotels &amp; Resorts. Đồ án môn học Quản lý Khách sạn.</p>
            <a href="#page-top"><span aria-hidden="true">↑</span> Lên đầu trang</a>
        </div>
    </div>
</footer>
