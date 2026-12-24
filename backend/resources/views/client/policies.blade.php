@extends('layouts.client')

@section('title', 'Chính sách | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div class="au-info-wrap">
        <div style="margin-bottom:32px">
            <p class="au-kicker">Thông tin minh bạch</p>
            <h1 class="au-heading">Chính sách đặt phòng.</h1>
            <p class="au-sub">Những quy định rõ ràng giúp chuyến đi của bạn luôn thuận tiện và an tâm.</p>
        </div>

        <section class="au-panel">
            <h2>Quy định nhận &amp; trả phòng</h2>
            <p>Giờ nhận phòng từ <strong>14:00</strong> và trả phòng trước <strong>12:00</strong> (giờ Việt Nam). Ngày trả phòng phải sau ngày nhận phòng tối thiểu 1 đêm. Vui lòng liên hệ chi nhánh nếu bạn cần nhận phòng sớm hoặc trả phòng muộn.</p>
        </section>

        <section class="au-panel">
            <h2>Giữ phòng &amp; xác nhận đơn</h2>
            <p>Đơn đặt phòng ở trạng thái <strong>Chờ xác nhận</strong> sẽ được giữ phòng trong vòng <strong>1 giờ</strong>. Sau thời gian này nếu chưa được xác nhận, hệ thống tự động mở lại lịch phòng cho khách khác.</p>
        </section>

        <section class="au-panel">
            <h2>Thanh toán &amp; hoá đơn điện tử</h2>
            <p>Quý khách có thể thanh toán trực tiếp tại quầy lễ tân hoặc chuyển khoản nhanh qua <strong>VietQR động</strong> có sẵn trong trang hoá đơn (<code>/bookings/{id}/invoice</code>) và trang tra cứu đơn (<code>/lookup</code>).</p>
        </section>

        <section class="au-panel">
            <h2>Chính sách huỷ &amp; đánh giá</h2>
            <p>Khách hàng có thể huỷ đơn trước khi check-in ngay trong mục <strong>Lịch sử đặt phòng</strong>. Để đảm bảo đánh giá trung thực, chức năng đánh giá chỉ mở sau khi hoàn tất cả 4 bước: xác nhận, check-in, thanh toán và check-out.</p>
        </section>
    </div>
</main>
@endsection
