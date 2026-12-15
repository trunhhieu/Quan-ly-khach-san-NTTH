
<?php

/*
|--------------------------------------------------------------------------
| ROOM FILTER
|--------------------------------------------------------------------------
| Lấy các điều kiện lọc từ URL của rooms.php
|
| Ví dụ:
| rooms.php?room_size=Small&floor=2&balcony=1&discount=1
|
*/


/* =========================
   LOẠI PHÒNG
========================= */

$selectedRoomSize =
    $_GET['room_size'] ?? '';

$selectedRoomSize = is_string($selectedRoomSize)
    ? ucfirst(strtolower($selectedRoomSize))
    : '';

$isSmallSelected =
    $selectedRoomSize === 'Small';

$isLargeSelected =
    $selectedRoomSize === 'Large';


/* =========================
   TẦNG
========================= */

$selectedFloor =
    $_GET['floor'] ?? '';

$selectedFloor = is_string($selectedFloor)
    && in_array($selectedFloor, ['2', '3', '4', '5'], true)
        ? $selectedFloor
        : '';


/* =========================
   BAN CÔNG
========================= */

$selectedBalcony =
    ($_GET['balcony'] ?? '') === '1'
        ? '1'
        : '';


/* =========================
   GIẢM GIÁ
========================= */

$selectedDiscount =
    ($_GET['discount'] ?? '') === '1'
        ? '1'
        : '';

?>


<aside
    class="room-filter"
    id="roomFilter"
>

    <!-- =========================
         HEADER BỘ LỌC
    ========================= -->

    <div class="room-filter-header">

        <h2>
            Bộ lọc phòng
        </h2>

        <button
            type="button"
            class="clear-filter-button"
            id="clearRoomFilter"
        >
            Xóa bộ lọc
        </button>

    </div>


    <!-- =========================
         LOẠI PHÒNG
    ========================= -->

    <div class="filter-group">

        <h3>
            Loại phòng
        </h3>


        <!-- PHÒNG NHỎ -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="room_size"
                value="Small"
                data-filter="room-type"

                <?= $isSmallSelected
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Phòng nhỏ
            </span>

            <small>
                1 - 2 người
            </small>

        </label>


        <!-- PHÒNG LỚN -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="room_size"
                value="Large"
                data-filter="room-type"

                <?= $isLargeSelected
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Phòng lớn
            </span>

            <small>
                3 - 4 người
            </small>

        </label>

    </div>


    <!-- =========================
         TIỆN NGHI
    ========================= -->

    <div class="filter-group">

        <h3>
            Tiện nghi
        </h3>


        <!-- BAN CÔNG -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="balcony"
                value="1"
                data-filter="balcony"

                <?= $selectedBalcony === '1'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Ban công
            </span>

        </label>

    </div>


    <!-- =========================
         TẦNG
    ========================= -->

    <div class="filter-group">

        <h3>
            Tầng
        </h3>


        <!-- TẦNG 2 -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="floor"
                value="2"
                data-filter="floor"

                <?= $selectedFloor === '2'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Tầng 2
            </span>

        </label>


        <!-- TẦNG 3 -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="floor"
                value="3"
                data-filter="floor"

                <?= $selectedFloor === '3'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Tầng 3
            </span>

        </label>


        <!-- TẦNG 4 -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="floor"
                value="4"
                data-filter="floor"

                <?= $selectedFloor === '4'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Tầng 4
            </span>

        </label>


        <!-- TẦNG 5 -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="floor"
                value="5"
                data-filter="floor"

                <?= $selectedFloor === '5'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Tầng 5
            </span>

        </label>

    </div>


    <!-- =========================
         ƯU ĐÃI
    ========================= -->

    <div class="filter-group">

        <h3>
            Ưu đãi
        </h3>


        <!-- CÓ GIẢM GIÁ -->

        <label class="filter-option">

            <input
                type="checkbox"
                class="room-filter-input"
                name="discount"
                value="1"
                data-filter="discount"

                <?= $selectedDiscount === '1'
                    ? 'checked'
                    : '' ?>
            >

            <span>
                Có giảm giá
            </span>

        </label>

    </div>

</aside>
