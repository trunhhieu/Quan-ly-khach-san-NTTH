@extends('layouts.client')

@section('title', 'Chi tiết phòng 305 - NTTH Hotel')

@push('styles')
<link
        rel="stylesheet"
        href="{{ asset('client/css/room-search.css') }}"
    >
<link
        rel="stylesheet"
        href="{{ asset('client/css/room-detail.css') }}"
    >
@endpush

@section('content')
<!-- =========================
         HEADER
    ========================= -->

    





    <!-- =========================
         LOGIN / REGISTER MODAL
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
         NỘI DUNG CHI TIẾT PHÒNG
    ========================= -->

    <main class="room-detail-page">

        <div class="room-detail-container">


            <!-- =========================
                 ĐƯỜNG DẪN QUAY LẠI
            ========================= -->

            <div class="room-detail-breadcrumb">

                <a
                    href="{{ route('rooms.show', ['room' => 305]) }}"
                >
                    Danh sách phòng
                </a>

                <span>/</span>

                <span>
                    
                </span>

            </div>


            <!-- =========================
                 TÊN PHÒNG
            ========================= -->

            <section class="room-detail-heading">

                <div class="room-detail-eyebrow">KHÔNG GIAN LƯU TRÚ</div>

                <h1>
                    
                </h1>

                
                    <a class="room-heading-rating" href="#room-reviews">
                        
                            <span class="room-heading-rating-star" aria-hidden="true">★</span>
                            <strong>4,8 / 5</strong>
                            <span>· 12 đánh giá</span>
                        
                            <span>Chưa có đánh giá</span>
                        
                    </a>
                

                
                <p>

                    

                    |

                    Tầng 

                    |

                    Có ban công

                </p>
                

            </section>


            <!-- =========================
                 THƯ VIỆN ẢNH PHÒNG
            ========================= -->

            <section class="room-detail-gallery-section">

    




    <p class="gallery-empty">
        
    </p>



    <p class="gallery-empty">
        Hạng này hiện chưa có hình ảnh.
    </p>



    <div class="room-detail-gallery">

        <!-- =========================
             ẢNH LỚN BÊN TRÁI
        ========================= -->

        <div class="gallery-main">

            <button
                type="button"
                class="gallery-image-button"
                data-gallery-index="0"
                data-image-url="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                aria-label="Xem ảnh phòng số 1"
            >

                <img
                    src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                    alt="Ảnh chính của "
                >

            </button>

        </div>


        <!-- =========================
             6 ẢNH NHỎ BÊN PHẢI
        ========================= -->

        <div class="gallery-side">

            

            

                <div
                    class="gallery-thumb gallery-more"
                >

                    <button
                        type="button"
                        class="gallery-image-button"
                        data-gallery-index=""
                        data-image-url="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                        aria-label="Xem ảnh phòng số "
                    >

                        <img
                            src="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
                            alt="Ảnh  của "
                            loading="lazy"
                        >

                        

                            <span class="gallery-overlay">
                                Xem tất cả ảnh
                            </span>

                        

                    </button>

                </div>

            

        </div>

    </div>


    <!-- =========================
         CÁC ẢNH CÒN LẠI
         DÙNG TRONG LIGHTBOX
    ========================= -->

    <div id="galleryExtraImages" hidden>

        

            <span
                data-gallery-index=""
                data-image-url="{{ asset('client/images/roomimage/301/room301-1.jpg') }}"
            ></span>

        

    </div>


    <!-- =========================
         CỬA SỔ PHÓNG TO ẢNH
    ========================= -->

    <div
        class="room-gallery-lightbox"
        id="roomGalleryLightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Thư viện ảnh phòng"
        hidden
    >

        <button
            type="button"
            class="gallery-lightbox-close"
            id="galleryLightboxClose"
            aria-label="Đóng thư viện ảnh"
        >
            &times;
        </button>

        <button
            type="button"
            class="gallery-lightbox-prev"
            id="galleryLightboxPrev"
            aria-label="Ảnh trước"
        >
            &#10094;
        </button>

        <div class="gallery-lightbox-content">

            <img
                id="galleryLightboxImage"
                alt="Ảnh phòng được phóng to"
            >

            <p id="galleryLightboxCounter"></p>

        </div>

        <button
            type="button"
            class="gallery-lightbox-next"
            id="galleryLightboxNext"
            aria-label="Ảnh tiếp theo"
        >
            &#10095;
        </button>

    </div>




</section>


            <!-- =========================
                 THÔNG TIN PHÒNG
            ========================= -->

            <section class="room-detail-info-section">

                <h2>Thông tin hạng phòng</h2>

                <div class="room-detail-info">

                    
                        <p>Còn 3 phòng trống</p>
                        
                    
                    <p style="grid-column: 1 / -1; overflow-wrap: anywhere;">
                        <strong>Địa chỉ:</strong>
                        
                    </p>

                    <!-- SỐ PHÒNG -->

                    <p>
                        <strong>Số phòng:</strong>

                        305
                    </p>


                    <!-- LOẠI PHÒNG -->

                    <p>
                        <strong>Loại phòng:</strong>

                        
                    </p>


                    <!-- TẦNG -->

                    <p>
                        <strong>Tầng:</strong>

                        
                    </p>


                    <!-- BAN CÔNG -->

                    <p>
                        <strong>Ban công:</strong>

                        Có
                    </p>
                    

                </div>

            </section>


            <!-- =========================
                 DỊCH VỤ BỔ SUNG
                 LẤY TỪ DATABASE services
            ========================= -->

            


<section class="room-detail-services-section">

    <h2>Dịch vụ bổ sung cho chuyến đi</h2>

    <p class="room-service-description">
        Bạn có thể lựa chọn các dịch vụ ăn uống
        cho thời gian lưu trú của mình.
    </p>

    

        <p>Không thể tải danh sách dịch vụ.</p>

    

        <p>Hiện chưa có dịch vụ bổ sung.</p>

    

        <div class="room-service-list">

            

                

                <label class="room-service-item">

                    <input
                        type="checkbox"
                        class="room-service-checkbox"
                        name="selected_services[]"
                        value=""
                        checked
                        data-price="1.200.000"
                    >

                    <div class="room-service-info">

                        <h3>
                            Thông tin mẫu
                        </h3>

                        <p>
                            1.200.000
                            / người / ngày
                        </p>

                    </div>

                </label>

            

        </div>

        <div class="room-service-guests">

            <label for="serviceGuestCount">
                Số người sử dụng dịch vụ
            </label>

            <select id="serviceGuestCount">

                

                    <option value="" selected>
                         người
                    </option>

                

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

    

</section>



            <!-- =========================
                 GIÁ PHÒNG VÀ TỔNG TIỀN
            ========================= -->

            <section
                class="room-detail-price-section"
                id="roomPriceSection"
                data-room-price="1.200.000"
                data-nights="2"
                data-tier-detail
                aria-label="Chi phí lưu trú và thanh toán"
            >

                <div class="room-price-eyebrow">CHI PHÍ LƯU TRÚ</div>

                <h2>
                    Giá phòng và tổng tiền
                </h2>


                <!-- =========================
                     CHƯA CÓ GIÁ
                ========================= -->

                

                    <p>
                        Phòng hiện chưa được
                        thiết lập giá.
                    </p>


                <!-- =========================
                     ĐÃ CÓ GIÁ
                ========================= -->

                


                    <!-- =========================
                         GIÁ GỐC VÀ GIẢM GIÁ
                    ========================= -->

                    

                        <p>

                            Giá gốc mỗi đêm:

                            <del>
                                1.200.000
                            </del>

                        </p>

                        <p>
                            Giảm giá:
                            10%
                        </p>

                    


                    <!-- =========================
                         CHI TIẾT GIÁ
                    ========================= -->

                    <div class="room-price-summary">


                        <!-- GIÁ MỖI ĐÊM -->

                        <div class="room-price-row">

                            <span>
                                Giá phòng mỗi đêm
                            </span>

                            <strong>
                                1.200.000
                            </strong>

                        </div>


                        <!-- SỐ ĐÊM -->

                        <div class="room-price-row">

                            <span>
                                Số đêm lưu trú
                            </span>

                            <strong id="roomNightCount">
                                2 đêm
                            </strong>

                        </div>


                        <!-- TIỀN PHÒNG -->

                        <div class="room-price-row">

                            <span>
                                Tổng tiền phòng
                            </span>

                            <strong id="roomOnlyTotal">

                                1.200.000

                            </strong>

                        </div>


                        <!-- TIỀN DỊCH VỤ -->

                        <div class="room-price-row">

                            <span>
                                Chi phí dịch vụ bổ sung
                            </span>

                            <strong id="roomServicePrice">
                                0đ
                            </strong>

                        </div>


                        <!-- =========================
                             TỔNG TIỀN CUỐI
                        ========================= -->

                        <div
                            class="room-price-row room-price-total"
                        >

                            <span>
                                <strong>
                                    Tổng tiền dự kiến
                                </strong>
                            </span>

                            <strong id="roomGrandTotal" aria-live="polite" aria-atomic="true">

                                2

                            </strong>

                        </div>

                        <div class="room-payment-actions">
                            <p id="roomBookingConflict" class="room-detail-availability-error" role="alert" >Hạng này đã hết phòng trong khoảng ngày đã chọn.</p>
                            <button
                                type="button"
                                class="room-booking-button"
                                id="roomPaymentButton"
                                data-logged-in="1"
                                data-booking-room-id=""
                                data-booking-conflict="1"
                                data-booking-check-in="2026-12-10"
                                data-booking-check-out="2026-12-10"
                                
                            >
                                Thanh toán
                            </button>
                        </div>

                    </div>


                    <!-- =========================
                         KIỂM TRA NGÀY
                    ========================= -->

                    

                        <p class="room-detail-date-error">

                            2026-12-10

                        </p>

                    

                        <p class="room-detail-date-notice">

                            Vui lòng chọn ngày nhận phòng
                            và ngày trả phòng để tính
                            tổng tiền chuyến đi.

                        </p>

                    


                    <!-- =========================
                         NÚT ĐẶT PHÒNG
                         SẼ TRIỂN KHAI SAU
                    ========================= -->

                    <!--
                    <button
                        type="button"
                        class="room-booking-button"
                        id="bookRoomButton"
                    >
                        Đặt phòng ngay
                    </button>
                    -->


                

            </section>


            <!-- =========================
                 ĐÁNH GIÁ KHÁCH HÀNG
            ========================= -->

            


        </div>

    </main>




    <!-- =========================
         JAVASCRIPT
    ========================= -->

    <dialog id="roomPaymentDialog" class="room-payment-dialog" aria-labelledby="roomPaymentTitle">
    <div class="room-payment-heading">
        <h2 id="roomPaymentTitle">Thanh toán</h2>
        <button type="button" id="roomPaymentClose" class="room-payment-close" aria-label="Đóng">&times;</button>
    </div>
    <form id="roomPaymentForm" class="room-payment-form">
        <div class="room-payment-total">
            <span>Tổng số tiền</span>
            <strong id="roomPaymentTotal"></strong>
        </div>
        <label for="roomPaymentMethod">Phương thức thanh toán</label>
        <select id="roomPaymentMethod" name="payment_method" required>
            <option value="pay_at_hotel">Thanh toán tại khách sạn</option>
        </select>
        <p class="room-payment-note">Thanh toán khi đến khách sạn. Đơn đặt phòng sẽ chờ nhân viên xác nhận.</p>
        <label class="room-payment-terms" for="roomPaymentTerms">
            <input type="checkbox" id="roomPaymentTerms" name="terms_accepted" value="1" required>
            <span>Tôi đồng ý với <a href="{{ route('policies') }}" target="_blank" rel="noopener">điều khoản và dịch vụ</a> của khách sạn.</span>
        </label>
        <button type="submit" id="roomPaymentConfirm" class="room-booking-button" disabled>Xác nhận thanh toán</button>
    </form>
</dialog>

    

    

    

    
    

    <!-- TÍNH TIỀN DỊCH VỤ -->
@endsection

@push('scripts')
<script type="application/json" id="roomCalendarData"></script>
<script src="{{ asset('client/js/room-search.js') }}"></script>
<script src="{{ asset('client/js/room-booking-calendar.js') }}"></script>
<script src="{{ asset('client/js/room-detail-services.js') }}"></script>
<script src="{{ asset('client/js/room-detail-gallery.js') }}"></script>
@endpush
