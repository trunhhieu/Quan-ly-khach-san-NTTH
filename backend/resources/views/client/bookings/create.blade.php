@extends('layouts.client')

@section('title', 'Xác nhận đặt phòng | NTTH Hotel')

@push('styles')
<link rel="stylesheet" href="{{ asset('client/css/account.css') }}">
@endpush

@section('content')
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->




<main class="account-page">
    <a class="account-back" href="{{ route('rooms.index') }}">← Quay lại hạng phòng</a>
    <h1>Xác nhận đặt phòng</h1>
    
        <p class="account-message account-error" role="alert"></p>
    

    
        <div class="account-checkout">
            <section class="account-card">
                <h2>Thông tin liên hệ</h2>
                
                    <p>Đăng nhập để dùng thông tin từ hồ sơ và lưu đơn vào tài khoản của bạn.</p>
                    <button type="button" class="account-button" data-account-login>Đăng nhập</button>
                
                    <p>Bạn có thể sửa email và số điện thoại dưới đây nếu đặt hộ.</p>
                    <form class="account-form" method="post">
                        <input type="hidden" name="payment_method" value="pay_at_hotel">
                        <input type="hidden" name="csrf_token" value="Thông tin mẫu">
                        <input type="hidden" name="quoted_total" value="2.400.000">
                        <label for="contactEmail">Email liên hệ</label>
                        <input type="email" id="contactEmail" name="contact_email" value="minhanh@example.com"
                            maxlength="254" autocomplete="section-booking email" required>
                        <label for="contactPhone">Số điện thoại liên hệ</label>
                        <input type="tel" id="contactPhone" name="contact_phone" value="0901234567"
                            maxlength="32" autocomplete="section-booking tel" required>
                        <p class="account-note">Đơn sẽ được lưu trong tài khoản minhanh và chờ xác nhận.</p>
                        <label class="booking-terms">
                            <input type="checkbox" name="terms_accepted" value="1" checked required>
                            <span>Tôi đồng ý với <a href="{{ route('policies') }}" target="_blank" rel="noopener">điều khoản và dịch vụ</a>.</span>
                        </label>
                        <button class="account-button">Gửi yêu cầu đặt phòng</button>
                    </form>
                
            </section>
            <section class="account-card">
                <h2>Chưa phân hạng</h2>
                <dl class="account-summary">
                    <dt>Phương thức thanh toán</dt><dd>Thanh toán tại khách sạn</dd>
                    <dt>Nhận phòng</dt><dd></dd>
                    <dt>Trả phòng</dt><dd></dd>
                    <dt>Thời gian lưu trú</dt><dd>2 đêm</dd>
                    
                        <dt>Bữa sáng</dt><dd> người</dd>
                    
                    <dt>Tổng tiền</dt><dd><strong>2.400.000đ</strong></dd>
                </dl>
            </section>
        </div>
    
</main>
@endsection

@push('scripts')
<script>
        document.querySelector("[data-account-login]")?.addEventListener("click", function () {
            document.getElementById("openLoginModal")?.click();
        });
    </script>
@endpush
