@extends('layouts.client')

@section('title', 'Hỗ trợ | NTTH Hotel')

@section('content')
<main class="hotel-info">
        <h1>Hỗ trợ khách hàng</h1>
        <section id="faq">
            <h2>Câu hỏi thường gặp (FAQ)</h2>
            <details>
                <summary>Làm sao để xem phòng trống theo địa điểm?</summary>
                <p>Vào <a href="{{ route('rooms.index') }}">Đặt phòng</a> và chọn địa điểm. Chọn thêm ngày nhận và trả phòng để xem kết quả theo kỳ lưu trú.</p>
            </details>
            <details>
                <summary>Tôi có thể hủy đơn đặt phòng ở đâu?</summary>
                <p>Đăng nhập và mở <a href="{{ route('bookings.index') }}">Lịch sử đặt phòng</a>. Chọn Hủy đặt phòng nếu đơn còn đủ điều kiện.</p>
            </details>
            <details>
                <summary>Tôi thanh toán bằng cách nào?</summary>
                <p>Website hiện hỗ trợ đặt phòng và thanh toán tại khách sạn. Vui lòng hỏi cơ sở về thẻ hoặc chuyển khoản QR trước khi thanh toán.</p>
            </details>
        </section>
    </main>

     
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->
@endsection
