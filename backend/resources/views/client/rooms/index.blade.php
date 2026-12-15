@extends('layouts.client')

@section('title', 'Đặt phòng')

@push('styles')
<link
        rel="stylesheet"
        href="{{ asset('client/css/room-search.css') }}"
    >
<link
        rel="stylesheet"
        href="{{ asset('client/css/Room-filter.css') }}"
    >
<link
        rel="stylesheet"
        href="{{ asset('client/css/room-list.css') }}"
    >
@endpush

@section('content')
<!-- =========================
         HEADER
    ========================= -->

    





    <!-- =========================
         MODAL ĐĂNG NHẬP / ĐĂNG KÝ
    ========================= -->

     
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->






    <!-- =========================
         THANH TÌM KIẾM
    ========================= -->

    


<section class="room-search-section room-search-section--detail">

    <!-- =========================
         TIÊU ĐỀ
    ========================= -->

    
    <div class="room-search-heading">

        <h2>
            Tìm phòng trống cho chuyến đi của bạn
        </h2>

    </div>
    


    <!-- =========================
         FORM TÌM KIẾM
    ========================= -->

    <form
        class="room-search-form room-search-form--auto"
        action="customer/room-detail.php"
        method="GET"
        id="roomSearchForm"
        data-server-now=""
        data-auto-search
    >

        
            <input type="hidden" name="sort" value="">
        


        <!-- =========================
             GIỮ THÔNG TIN CHI TIẾT
        ========================= -->

        
            
                <input type="hidden" name="" value="">
            
        


        

        <!-- =========================
             NGÀY NHẬN PHÒNG
        ========================= -->

        <div class="search-field">

            <label for="checkIn">
                Ngày nhận phòng
            </label>

            <input
                type="text"
                id="checkIn"
                min="2026-12-10"
                readonly inputmode="none" aria-haspopup="dialog" placeholder="Chọn ngày"
                name="check_in"
                value="2026-12-10"
                
            >

        </div>


        <!-- =========================
             NGÀY TRẢ PHÒNG
        ========================= -->

        <div class="search-field">

            <label for="checkOut">
                Ngày trả phòng
            </label>

            <input
                type="text"
                id="checkOut"
                min="2026-12-10"
                readonly inputmode="none" aria-haspopup="dialog" placeholder="Chọn ngày"
                name="check_out"
                value="2026-12-10"
                
            >

        </div>


        <!-- =========================
             GIỮ ĐIỀU KIỆN LỌC
             CHỈ DÙNG CHO rooms.php
        ========================= -->

        

            <input
                type="hidden"
                name="floor"
                id="searchFloor"
                value=""
            >

            <input
                type="hidden"
                name="balcony"
                id="searchBalcony"
                value=""
            >

            <input
                type="hidden"
                name="discount"
                id="searchDiscount"
                value=""
            >

        


        <!-- =========================
             NÚT TÌM KIẾM TRANG CHỦ
        ========================= -->

        
        <div class="search-button-wrapper">

            <button
                type="submit"
                class="search-room-button"
            >

                Tìm phòng

            </button>

        </div>
        

    </form>

    
        
        
        <dialog id="roomDateDialog" class="room-date-dialog" aria-labelledby="roomDateTitle">
            <div class="room-date-heading">
                <h2 id="roomDateTitle">Chọn ngày nhận phòng</h2>
                <button type="button" id="roomDateClose" aria-label="Đóng">&times;</button>
            </div>
            <div class="room-date-navigation">
                <button type="button" id="roomDatePrevious" aria-label="Tháng trước">&#8249;</button>
                <strong id="roomDateMonth" aria-live="polite"></strong>
                <button type="button" id="roomDateNext" aria-label="Tháng sau">&#8250;</button>
            </div>
            <div class="room-date-weekdays" aria-hidden="true"><span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span></div>
            <div id="roomDateGrid" class="room-date-grid" role="group" aria-label="Ngày trong tháng"></div>
        </dialog>
        <p id="roomStayError" class="room-stay-error" role="alert" hidden></p>
    
</section>



    <!-- =========================
         NỘI DUNG TRANG PHÒNG
    ========================= -->

    <main class="rooms-page">

        <div class="rooms-container">


            <!-- BỘ LỌC BÊN TRÁI -->

            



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

                checked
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

                checked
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

                checked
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

                checked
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

                checked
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

                checked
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

                checked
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

                checked
            >

            <span>
                Có giảm giá
            </span>

        </label>

    </div>

</aside>



            <!-- DANH SÁCH BÊN PHẢI -->

            <section class="rooms-list">

                <form class="room-sort-bar" id="roomSortForm" action="customer/rooms.php" method="GET">
                    
                        
                            <input type="hidden" name="" value="">
                        
                    
                    <label for="roomSort">Sắp xếp theo</label>
                    <select id="roomSort" name="sort">
                        
                            <option value="" selected></option>
                        
                    </select>
                    <button type="submit" id="roomSortSubmit">Áp dụng</button>
                </form>

                


<section class="room-list-section" id="room-list">

    <!-- =========================
         TIÊU ĐỀ DANH SÁCH
    ========================= -->



    <!-- =========================
         DANH SÁCH PHÒNG
    ========================= -->


    <div class="room-list-container">


        <!-- =========================
             LỖI TẢI DỮ LIỆU
        ========================= -->

        

            <div class="room-list-empty" role="status">
                <h3>Xin hãy chọn địa điểm bạn muốn đến</h3>
            </div>

        

            <div class="room-list-empty" role="status">
                <h3>Phòng Deluxe</h3>
            </div>

        

            <div class="room-list-empty">

                <h3>
                    Không thể tải danh sách phòng
                </h3>

                <p>
                    Đã xảy ra lỗi khi lấy dữ liệu.
                    Vui lòng thử lại sau.
                </p>

            </div>


        <!-- =========================
             KHÔNG TÌM THẤY PHÒNG
        ========================= -->

        

            <div class="room-list-empty">

                <h3>
                    Không tìm thấy phòng phù hợp
                </h3>

                <p>
                    Hiện chưa có phòng phù hợp
                    để hiển thị.
                </p>

            </div>


        <!-- =========================
             HIỂN THỊ DANH SÁCH PHÒNG
        ========================= -->

        

            

                


                <!-- =========================
                     CARD PHÒNG
                ========================= -->

                <article class="room-card">


                    <!-- =========================
                         1. ẢNH PHÒNG
                    ========================= -->

                    <div class="room-card-image">

                        <img
                            src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                            alt=""
                            loading="lazy"
                        >

                    </div>


                    <!-- =========================
                         2. THÔNG TIN PHÒNG
                    ========================= -->

                    <div class="room-card-info">


                        <!-- TÊN PHÒNG -->

                        <h3 class="room-card-title">

                            

                        </h3>


                        <p class="room-card-type">
                            Còn 3 phòng trống
                        </p>

                        <h4 class="room-card-info-title">Thông tin phòng</h4>
                        <div class="room-card-details">
                            
                        </div>

                    </div>


                    <!-- =========================
                         3. GIÁ PHÒNG
                    ========================= -->

                    <div class="room-card-price">


                        <!-- =========================
                             GIẢM GIÁ
                        ========================= -->

                        

                            <span class="room-discount">

                                Giảm 10%

                            </span>


                            <!-- GIÁ GỐC -->

                            <span class="room-original-price">

                                1.200.000

                            </span>

                        


                        <!-- =========================
                             GIÁ MỖI ĐÊM
                        ========================= -->

                        <div class="room-night-price">

                            <strong>

                                Từ 1.200.000

                            </strong>

                            <span>
                                / đêm
                            </span>

                        </div>


                        <!-- =========================
                             TỔNG TIỀN
                        ========================= -->

                        <div class="room-total-price">

                            

                                <p>

                                    Tổng tiền phòng
                                    (2 đêm)

                                </p>

                                <strong>

                                    Từ 1.200.000

                                </strong>

                            

                                <p>
                                    Chọn ngày lưu trú để
                                    xem tổng tiền
                                </p>

                            

                        </div>


                        <!-- =========================
                             XEM CHI TIẾT PHÒNG
                        ========================= -->

                        <a
                            href="{{ route('rooms.show', ['room' => 305]) }}"
                            class="room-detail-button"
                        >

                            Xem chi tiết

                        </a>

                    </div>

                </article>

            

        

    </div>

    
        <nav class="room-list-pagination" aria-label="Phân trang danh sách phòng">
            
                <a href="{{ route('rooms.show', ['room' => 305]) }}">&laquo; Trước</a>
            

            
            
                <a href="{{ route('rooms.show', ['room' => 305]) }}" aria-label="Trang 1">1</a>
                <span aria-hidden="true">…</span>
            

            
                
                    <span class="is-current" aria-current="page" aria-label="Trang 1">1</span>
                
                    <a href="{{ route('rooms.show', ['room' => 305]) }}" aria-label="Trang 1"></a>
                
            

            
                <span aria-hidden="true">…</span>
                <a href="1.200.000" aria-label="Trang 1.200.000">1.200.000</a>
            

            
                <a href="{{ route('rooms.show', ['room' => 305]) }}">Sau &raquo;</a>
            
        </nav>
    
</section>


            </section>

        </div>

    </main>


    <!-- =========================
         JAVASCRIPT
    ========================= -->
@endsection

@push('scripts')
<script type="application/json" id="roomCalendarData"></script>
<script src="{{ asset('client/js/Room-filter.js') }}"></script>
<script src="{{ asset('client/js/room-search.js') }}"></script>
<script src="{{ asset('client/js/room-booking-calendar.js') }}"></script>
@endpush
