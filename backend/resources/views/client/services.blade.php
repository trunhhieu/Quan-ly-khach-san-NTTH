@extends('layouts.client')

@section('title', 'Dịch vụ | NTTH Hotel')

@push('styles')
<link rel="stylesheet" href="{{ asset('client/css/dining.css') }}">
@endpush

@section('content')
<main class="services-page">
        <h1>Dịch vụ</h1>
        <details class="service-disclosure">
            <summary>Dịch vụ ăn uống</summary>
            <section class="service-content" id="thuc-don" aria-labelledby="dining-menu-title">
                <h2 id="dining-menu-title">Thực đơn</h2>
                <ul class="dining-menu-grid">
                    
                        <li>
                            <h3>Phở bò</h3>
                            <p>Món ăn tươi ngon được phục vụ tại khách sạn.</p>
                        </li>
                    
                </ul>
            </section>
        </details>
        <details class="service-disclosure">
            <summary>Dịch vụ giặt quần áo</summary>
            <section class="service-content" id="giat-quan-ao" aria-labelledby="laundry-rules-title">
                <h2 id="laundry-rules-title">Quy định giặt quần áo</h2>
                <ol class="laundry-rules">
                    <li><strong>Gửi đồ tại lễ tân.</strong> Cho nhân viên biết số phòng, số lượng quần áo và yêu cầu giặt riêng nếu có.</li>
                    <li><strong>Kiểm tra túi áo, túi quần.</strong> Lấy hết tiền, giấy tờ, thiết bị điện tử và đồ cá nhân trước khi giao.</li>
                    <li><strong>Báo trước về đồ cần chăm sóc riêng.</strong> Cho nhân viên biết nếu đồ dễ phai màu, có vết bẩn đặc biệt hoặc có nhãn yêu cầu giặt tay hay giặt khô. Nhân viên sẽ xác nhận món đồ có thể nhận giặt.</li>
                    <li><strong>Xác nhận phí và thời gian trả đồ.</strong> Lễ tân báo giá và giờ trả dự kiến trước khi nhận. Nếu cần lấy gấp hoặc sắp trả phòng, hãy báo thời điểm cần nhận để lễ tân kiểm tra khả năng phục vụ.</li>
                    <li><strong>Kiểm tra khi nhận lại.</strong> Đối chiếu số lượng và tình trạng quần áo. Báo ngay cho lễ tân nếu thiếu đồ hoặc có vấn đề cần xử lý.</li>
                </ol>
            </section>
        </details>
    </main>

     
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->
@endsection
