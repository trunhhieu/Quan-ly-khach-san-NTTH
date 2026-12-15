@extends('layouts.client')

@section('title', 'Grand Hotel')

@push('styles')
<link
    rel="stylesheet"
    href="{{ asset('client/css/home-slider.css') }}"
    >
<link
    rel="stylesheet"
    href="{{ asset('client/css/room-search.css') }}"
    >
<link rel="stylesheet" href="{{ asset('client/css/home.css') }}">
@endpush

@section('content')
<main>
    


<section class="hero-slider">

    


        <div class="slides">

            

                <div
                    class="hero-slide
                    active"
                >


                    

                        <a
                            href="{{ route('rooms.show', ['room' => 305]) }}"
                            class="banner-link"
                        >

                            <img
                                src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                                alt="Banner"
                            >

                        </a>


                    


                        <img
                            src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                            alt="Banner"
                        >


                    


                </div>

            

        </div>



        <!-- =========================
             NÚT TRÁI / PHẢI
        ========================= -->

        


            <button
                type="button"
                class="slider-arrow slider-prev"
                id="sliderPrev"
                aria-label="Banner trước"
            >
                &#10094;
            </button>


            <button
                type="button"
                class="slider-arrow slider-next"
                id="sliderNext"
                aria-label="Banner tiếp theo"
            >
                &#10095;
            </button>



            <!-- =========================
                 DOTS
            ========================= -->

            <div class="slider-dots">

                

                    <button
                        type="button"
                        class="slider-dot
                        active"
                        data-slide=""
                        aria-label="Banner "
                    >
                    </button>

                

            </div>


        


    


        <div class="no-banner">

            Chưa có banner nào.

        </div>


    

</section>
    <div class="home-room-search">
        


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

    </div>
    


    <section class="featured-rooms" aria-labelledby="featured-rooms-title">
        <h2 id="featured-rooms-title">Hạng phòng nổi bật</h2>
        <div class="featured-rooms-grid">
            
                
                <article class="featured-room">
                    
                        <div class="featured-room-photo">
                            <img src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                                alt="Thông tin mẫu"
                                width="360" height="210" loading="lazy">
                        </div>
                    
                    <div class="featured-room-content">
                        <h3>Phòng Deluxe</h3>
                        <div class="featured-room-meta">
                            <span>Thông tin mẫu</span>
                            
                                <span class="featured-room-discount">Giảm 10%</span>
                            
                        </div>
                        <div class="featured-room-actions">
                            <span><strong>1.200.000 ₫</strong> <small>/ đêm</small></span>
                            <a href="{{ route('rooms.show', ['room' => 305]) }}" aria-label="Thông tin mẫu">Đặt phòng</a>
                        </div>
                    </div>
                </article>
            
        </div>
    </section>


</main>
 
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->
@endsection

@push('scripts')
<script type="application/json" id="roomCalendarData"></script>
<script src="{{ asset('client/js/home-slider.js') }}"></script>
<script src="{{ asset('client/js/room-search.js') }}"></script>
@endpush
