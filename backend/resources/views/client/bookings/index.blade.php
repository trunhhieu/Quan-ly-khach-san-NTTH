@extends('layouts.client')

@section('title', 'Lịch sử đặt phòng | NTTH Hotel')

@push('styles')
<link rel="stylesheet" href="{{ asset('client/css/account.css') }}">
@endpush

@section('content')
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->




<main class="account-page">
    
        <p class="account-message" role="status"></p>
    
    <h1>Lịch sử đặt phòng</h1>
    
        <section class="account-card">
            <p>Đăng nhập để xem đơn đặt phòng của bạn.</p>
            <button type="button" class="account-button" data-account-login>Đăng nhập</button>
        </section>
    
        <p>Bạn chưa có đơn đặt phòng.</p>
        <a class="account-back" href="{{ route('rooms.index') }}">Tìm phòng</a>
    
        
            <p class="account-message" role="status">Đã gửi yêu cầu đặt phòng #.</p>
        
        <div class="account-bookings">
            
                
                <article class="account-card">
                    
                        <p class="account-note">Đơn đang giữ phòng, chờ nhân viên xác nhận. Nếu chưa được xác nhận trước 10/12/2026, đơn sẽ tự động bị xóa và phòng được mở đặt lại.</p>
                    
                    <h2>Phòng 305 · Đơn #</h2>
                    <dl class="account-summary">
                        <dt>Địa điểm phòng</dt><dd>Thông tin mẫu</dd>
                        <dt>Đặt lúc</dt><dd>10/12/2026</dd>
                        <dt>Nhận phòng</dt><dd>10/12/2026</dd>
                        <dt>Trả phòng</dt><dd>10/12/2026</dd>
                        <dt>Trạng thái đặt phòng</dt><dd>Thông tin mẫu</dd>
                        <dt>Thanh toán</dt><dd>Thông tin mẫu</dd>
                        <dt>Email liên hệ</dt><dd>minhanh@example.com</dd>
                        <dt>Số điện thoại liên hệ</dt><dd>0901234567</dd>
                        
                            <dt>Tổng tiền</dt><dd>2.400.000đ</dd>
                        
                    </dl>
                    
                        <button type="button" class="account-button" data-booking-review="" data-review-room="305">Xem lại đánh giá</button>
                    
                    
                        <button type="button" class="account-button account-button-danger" data-cancel-booking="" data-room-number="305">Hủy đặt phòng</button>
                    
                </article>
            
        </div>
    
</main>

    <dialog id="bookingReviewDialog" class="profile-edit-dialog booking-review-dialog" aria-labelledby="bookingReviewTitle">
        <div class="profile-edit-heading">
            <h2 id="bookingReviewTitle">Đánh giá phòng</h2>
            <button type="button" id="bookingReviewClose" class="profile-edit-close" aria-label="Đóng">&times;</button>
        </div>
        <form id="bookingReviewForm" class="account-form" action="routes/booking-review.php" method="post">
            <input type="hidden" name="csrf_token" value="Thông tin mẫu">
            <input type="hidden" name="booking_id" id="bookingReviewId">
            <fieldset class="booking-review-stars">
                <legend>Số sao bạn muốn đánh giá</legend>
                <div class="booking-star-options">
                    
                        <label><input type="radio" name="rating" value="" required><span aria-hidden="true">★</span><span class="booking-star-label"> sao</span></label>
                    
                </div>
                <p id="bookingRatingLabel" aria-live="polite">Chưa chọn số sao</p>
            </fieldset>
            <label for="bookingReviewComment">Đánh giá của bạn</label>
            <textarea id="bookingReviewComment" name="comment" rows="5" maxlength="2000" placeholder="Chia sẻ trải nghiệm lưu trú của bạn…" required></textarea>
            <p id="bookingReviewError" class="profile-edit-error" role="alert"></p>
            <div id="bookingReviewDeletePrompt" class="booking-review-delete-prompt" hidden>
                <p>Bạn có chắc muốn xóa đánh giá này?</p>
                <button type="button" class="account-button account-button-secondary" id="bookingReviewKeep">Giữ lại</button>
                <button type="button" class="account-button account-button-danger" id="bookingReviewConfirmDelete">Xác nhận xóa</button>
            </div>
            <div class="booking-review-actions">
                <button type="button" class="account-button account-button-danger" id="bookingReviewDelete" hidden>Xóa đánh giá</button>
                <button type="submit" class="account-button" id="bookingReviewSave">Gửi đánh giá</button>
            </div>
        </form>
    </dialog>
    
    <dialog id="cancelBookingDialog" class="profile-edit-dialog" aria-labelledby="cancelBookingTitle">
        <div class="profile-edit-heading">
            <h2 id="cancelBookingTitle">Hủy đặt phòng</h2>
            <button type="button" class="profile-edit-close" id="cancelBookingClose" aria-label="Đóng">&times;</button>
        </div>
        <p id="cancelBookingDescription"></p>
        <form id="cancelBookingForm" method="post" action="customer/my-bookings.php" aria-describedby="cancelBookingDescription">
            <input type="hidden" name="csrf_token" value="Thông tin mẫu">
            <input type="hidden" name="action" value="cancel-booking">
            <input type="hidden" name="booking_id" id="cancelBookingId">
            <div class="booking-cancel-actions">
                <button type="button" class="account-button account-button-secondary" id="cancelBookingBack">Quay lại</button>
                <button type="submit" class="account-button account-button-danger" id="cancelBookingConfirm">Xác nhận hủy</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script src="{{ asset('client/js/booking-review.js') }}"></script>
<script src="{{ asset('client/js/booking-cancel.js') }}"></script>
<script>
        document.querySelector("[data-account-login]")?.addEventListener("click", function () {
            document.getElementById("openLoginModal")?.click();
        });
    </script>
@endpush
