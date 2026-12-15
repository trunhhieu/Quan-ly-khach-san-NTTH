@extends('layouts.client')

@section('title', 'Chính sách | NTTH Hotel')

@section('content')
<main class="hotel-info">
        <h1>Chính sách đặt phòng</h1>
        <section id="nhan-tra-phong">
            <h2>Quy định nhận &amp; trả phòng</h2>
            <p>Từ 12 giờ trưa theo giờ Việt Nam, ngày nhận phòng sớm nhất có thể đặt là ngày mai. Ngày trả phòng phải sau ngày nhận phòng ít nhất một ngày. Vui lòng liên hệ cơ sở để xác nhận giờ nhận và trả phòng.</p>
        </section>
        <section id="huy-doi-lich">
            <h2>Chính sách hủy &amp; đổi lịch đặt phòng</h2>
            <p>Vào <a href="{{ route('bookings.index') }}">Lịch sử đặt phòng</a> để hủy các đơn còn đủ điều kiện. Nếu muốn đổi lịch hoặc cần hỗ trợ sau khi đã nhận phòng, vui lòng <a href="{{ route('support') }}">liên hệ bộ phận hỗ trợ</a>.</p>
        </section>
        <section id="bao-mat">
            <h2>Chính sách bảo mật thông tin</h2>
            <p>Thông tin tài khoản và liên hệ được dùng để xác minh tài khoản, xử lý đặt phòng và hỗ trợ khách hàng. Bạn có thể xem hoặc cập nhật thông tin trong <a href="{{ route('profile.show') }}">Thông tin cá nhân</a>.</p>
        </section>
    </main>

     
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->
@endsection
