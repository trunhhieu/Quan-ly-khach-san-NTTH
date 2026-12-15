<?php
$addresses = array_unique(array_column($infoRooms, 'Address'));
$address = count($addresses) === 1 ? trim((string) reset($addresses)) : '';
$balconies = array_unique(array_column($infoRooms, 'HasBalcony'));
?>
<p>
    <strong><?= $address !== '' ? 'Địa chỉ:' : 'Địa điểm:' ?></strong>
    <?= htmlspecialchars($address !== '' ? $address : $infoProvince, ENT_QUOTES, 'UTF-8') ?>
</p>
<?php if ($infoFloor !== ''): ?>
    <p><strong>Tầng:</strong> <?= htmlspecialchars($infoFloor, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($infoRoomType !== ''): ?>
    <p><strong>Loại phòng:</strong> <?= $infoRoomType === 'Small' ? 'Nhỏ' : 'Lớn' ?></p>
<?php endif; ?>
<?php if (count($balconies) === 1): ?>
    <p><strong>Ban công:</strong> <?= reset($balconies) ? 'Có' : 'Không' ?></p>
<?php endif; ?>
