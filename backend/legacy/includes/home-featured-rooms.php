<?php
$featuredRooms = [];
try {
    $featuredRooms = $pdo->query("
        SELECT ranked.Address, ranked.RoomTier,
            ranked.PricePerNight * (1 - ranked.DiscountPercent / 100) AS NightPrice,
            ranked.DiscountPercent,
            TRIM(SUBSTRING_INDEX(ranked.Address, ',', -1)) AS Province, ranked.ImagePath
        FROM (
            SELECT offers.*, ROW_NUMBER() OVER (
                PARTITION BY offers.RoomTier
                ORDER BY (offers.ImagePath IS NOT NULL) DESC, offers.CompletedStays DESC, offers.Address
            ) AS TierRank
            FROM (
                SELECT r.Address, r.RoomTier, p.PricePerNight,
                    LEAST(100, GREATEST(0, COALESCE(p.DiscountPercent, 0))) AS DiscountPercent,
                    SUM(COALESCE(r.CompletedBookingCount, 0)) AS CompletedStays,
                    (
                        SELECT i.ImagePath
                        FROM roomimages i
                        WHERE i.Address = r.Address AND i.RoomTier = r.RoomTier
                            AND i.IsPrimary = 1 AND TRIM(i.ImagePath) <> ''
                        ORDER BY i.SortOrder, i.Id
                        LIMIT 1
                    ) AS ImagePath
                FROM rooms r
                JOIN roomprices p ON p.Address = r.Address AND p.RoomTier = r.RoomTier
                WHERE r.Status = 'Available' AND r.RoomTier IS NOT NULL
                    AND TRIM(r.Address) <> '' AND p.PricePerNight > 0
                GROUP BY r.Address, r.RoomTier, p.PricePerNight, p.DiscountPercent
            ) AS offers
        ) AS ranked
        ORDER BY ranked.TierRank, (ranked.ImagePath IS NOT NULL) DESC, ranked.CompletedStays DESC, ranked.RoomTier, ranked.Address
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log('Featured rooms: ' . $error->getMessage());
}
$escapeFeatured = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>

<?php if ($featuredRooms): ?>
    <section class="featured-rooms" aria-labelledby="featured-rooms-title">
        <h2 id="featured-rooms-title">Hạng phòng nổi bật</h2>
        <div class="featured-rooms-grid">
            <?php foreach ($featuredRooms as $featuredRoom): ?>
                <?php
                $address = trim($featuredRoom['Address']);
                $province = $featuredRoom['Province'];
                $tier = $featuredRoom['RoomTier'];
                $imagePath = trim((string) $featuredRoom['ImagePath']);
                $discount = (float) $featuredRoom['DiscountPercent'];
                $detailUrl = 'room-detail.php?' . http_build_query([
                    'tier' => $tier,
                    'province' => $province,
                    'address' => $address,
                ]);
                ?>
                <article class="featured-room">
                    <?php if ($imagePath !== ''): ?>
                        <div class="featured-room-photo">
                            <img src="<?= $escapeFeatured($imagePath) ?>"
                                alt="<?= $escapeFeatured("Hạng $tier tại $province") ?>"
                                width="360" height="210" loading="lazy">
                        </div>
                    <?php endif; ?>
                    <div class="featured-room-content">
                        <h3><?= $escapeFeatured($tier) ?></h3>
                        <div class="featured-room-meta">
                            <span><?= $escapeFeatured($province) ?></span>
                            <?php if ($discount > 0): ?>
                                <span class="featured-room-discount">Giảm <?= rtrim(rtrim(number_format($discount, 2, ',', ''), '0'), ',') ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="featured-room-actions">
                            <span><strong><?= number_format((float) $featuredRoom['NightPrice'], 0, ',', '.') ?> ₫</strong> <small>/ đêm</small></span>
                            <a href="<?= $escapeFeatured($detailUrl) ?>" aria-label="<?= $escapeFeatured("Đặt phòng $tier tại $province") ?>">Đặt phòng</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
