@extends('layouts.client')

@section('title', 'Dịch vụ | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:32px">
        <p class="au-kicker">Nâng tầm kỳ nghỉ</p>
        <h1 class="au-heading">Dịch vụ &amp; Trải nghiệm.</h1>
        <p class="au-sub">Mọi dịch vụ có thể đặt kèm ngay khi chọn phòng hoặc yêu cầu tại quầy lễ tân 24/7.</p>
    </div>

    <div class="au-services-grid">
        @foreach ($services as $svc)
            <article class="au-panel" style="margin:0;display:flex;flex-direction:column;gap:8px">
                <span class="au-kicker" style="margin:0">Đặc quyền lưu trú</span>
                <h2 style="margin:0">{{ $svc->ServiceName }}</h2>
                <p>{{ $svc->Description ?: 'Dịch vụ chuẩn khách sạn cao cấp phục vụ tại tất cả chi nhánh NTTH Stays.' }}</p>
                <div style="margin-top:auto;padding-top:14px;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between">
                    <span class="au-card-price"><strong>{{ number_format((float) $svc->Price, 0, ',', '.') }} ₫</strong> / khách / đêm</span>
                    <a href="{{ route('rooms.index') }}" class="au-arrow-link">Đặt kèm phòng →</a>
                </div>
            </article>
        @endforeach
    </div>
</main>
@endsection
