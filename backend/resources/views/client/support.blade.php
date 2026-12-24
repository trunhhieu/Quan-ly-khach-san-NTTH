@extends('layouts.client')

@section('title', 'Hỗ trợ | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div class="au-info-wrap">
        <div style="margin-bottom:32px">
            <p class="au-kicker">Luôn đồng hành 24/7</p>
            <h1 class="au-heading">Hỗ trợ khách hàng.</h1>
            <p class="au-sub">Giải đáp nhanh những câu hỏi thường gặp về đặt phòng, thanh toán và dịch vụ.</p>
        </div>

        <section class="au-panel au-accordion">
            <h2>Câu hỏi thường gặp</h2>
            <details open>
                <summary>Làm sao để tìm phòng trống theo địa điểm và ngày?</summary>
                <p>Nhập thành phố (Hà Nội, Đà Nẵng, TP. Hồ Chí Minh, Nha Trang, Đà Lạt), chọn ngày nhận/trả phòng ngay trên trang chủ hoặc trang Đặt phòng. Hệ thống tự động loại các phòng đã kín lịch.</p>
            </details>
            <details>
                <summary>Tôi có thể tra cứu đơn đặt phòng ở đâu?</summary>
                <p>Sau khi đăng nhập tài khoản, bạn có thể vào mục <strong>Tra cứu đơn</strong> (<code>/lookup</code>), nhập mã đặt phòng cùng email hoặc số điện thoại để xem tiến trình và mã VietQR.</p>
            </details>
            <details>
                <summary>Tôi lấy hoá đơn PDF ở đâu?</summary>
                <p>Đăng nhập tài khoản → <strong>Lịch sử đặt phòng</strong> → bấm nút <strong>Xem hoá đơn / In PDF</strong>. Tại trang hoá đơn, nhấn <strong>In / Xuất PDF</strong> để lưu file A4.</p>
            </details>
            <details>
                <summary>Khi nào tôi có thể gửi đánh giá cho phòng đã ở?</summary>
                <p>Sau khi nhân viên xác nhận hoàn tất thanh toán và check-out, nút <strong>Đánh giá</strong> sẽ tự động xuất hiện trong lịch sử đặt phòng của bạn.</p>
            </details>
        </section>

        <section class="au-panel" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:16px">
            <div>
                <h2 style="margin-bottom:4px">Cần hỗ trợ trực tiếp?</h2>
                <p>Hotline lễ tân: <strong>0243 869 1234</strong> · Email: <strong>support@ntth.local</strong></p>
            </div>
            <a href="{{ route('bookings.lookup') }}" class="au-btn au-btn--primary">Tra cứu đơn ngay →</a>
        </section>
    </div>
</main>
@endsection
