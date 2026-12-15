
<?php

/* =========================
   LẤY DANH SÁCH DỊCH VỤ
========================= */

$services = [];
$serviceLoadError = false;
require_once dirname(__DIR__, 2) . '/app/Legacy/Services/ServicePricing.php';

try {

    $services = ServicePricing::forAddress($pdo, (string) $room['Address']);

} catch (PDOException $e) {

    error_log(
        'Lỗi tải dịch vụ: ' . $e->getMessage()
    );

    $serviceLoadError = true;
}


/* =========================
   SỨC CHỨA PHÒNG
========================= */

$maxServiceGuests = $roomType === 'Small' ? 2 : 4;
$selectedDetailServices = ($isTierDetail ?? false) && is_array($_GET['selected_services'] ?? null)
    ? $_GET['selected_services'] : [];
$selectedDetailGuestCount = ($isTierDetail ?? false)
    ? min($maxServiceGuests, max(1, filter_var($_GET['service_guests'] ?? 1, FILTER_VALIDATE_INT) ?: 1)) : 1;

?>

<section class="room-detail-services-section">

    <h2>Dịch vụ bổ sung cho chuyến đi</h2>

    <p class="room-service-description">
        Bạn có thể lựa chọn các dịch vụ ăn uống
        cho thời gian lưu trú của mình.
    </p>

    <?php if ($serviceLoadError): ?>

        <p>Không thể tải danh sách dịch vụ.</p>

    <?php elseif (empty($services)): ?>

        <p>Hiện chưa có dịch vụ bổ sung.</p>

    <?php else: ?>

        <div class="room-service-list">

            <?php foreach ($services as $service): ?>

                <?php
                    $serviceId = (int) $service['Id'];
                    $serviceName = (string) $service['ServiceName'];
                    $servicePrice = max(0, (float) $service['Price']);
                ?>

                <label class="room-service-item">

                    <input
                        type="checkbox"
                        class="room-service-checkbox"
                        name="selected_services[]"
                        value="<?= $serviceId ?>"
                        <?= in_array((string) $serviceId, $selectedDetailServices, true) ? 'checked' : '' ?>
                        data-price="<?= htmlspecialchars(
                            (string) $servicePrice,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <div class="room-service-info">

                        <h3>
                            <?= htmlspecialchars(
                                $serviceName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h3>

                        <p>
                            <?= formatDetailPrice($servicePrice) ?>
                            / người / ngày
                        </p>

                    </div>

                </label>

            <?php endforeach; ?>

        </div>

        <div class="room-service-guests">

            <label for="serviceGuestCount">
                Số người sử dụng dịch vụ
            </label>

            <select id="serviceGuestCount">

                <?php for (
                    $i = 1;
                    $i <= $maxServiceGuests;
                    $i++
                ): ?>

                    <option value="<?= $i ?>" <?= $i === $selectedDetailGuestCount ? 'selected' : '' ?>>
                        <?= $i ?> người
                    </option>

                <?php endfor; ?>

            </select>

        </div>

        <p class="room-service-note">

            Chi phí dịch vụ được tính theo
            số người và số ngày lưu trú.

        </p>

        <div class="room-service-summary">

            <span>
                Tổng chi phí dịch vụ:
            </span>

            <strong id="serviceTotalDisplay">
                0đ
            </strong>

        </div>

    <?php endif; ?>

</section>
