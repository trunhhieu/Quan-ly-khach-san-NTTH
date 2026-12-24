@extends('layouts.client')

@section('title', 'Lịch sử đặt phòng | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:28px">
        <p class="au-kicker">Tài khoản NTTH</p>
        <h1 class="au-heading">Lịch sử đặt phòng.</h1>
        <p class="au-sub">Theo dõi trạng thái xác nhận, xem hoá đơn điện tử PDF và mã thanh toán VietQR.</p>
    </div>

    <div class="au-search-layout" style="margin-top:0">
        <nav class="au-filter-panel" aria-label="Menu tài khoản" style="display:grid;gap:8px">
            <a href="{{ route('bookings.index') }}" class="au-btn au-btn--primary" style="justify-content:flex-start">Lịch sử đặt phòng</a>
            <a href="{{ route('bookings.lookup') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Tra cứu đơn</a>
            <a href="{{ route('profile.show') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Hồ sơ cá nhân</a>
            <a href="{{ route('profile.password') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Đổi mật khẩu</a>
        </nav>

        <section style="display:grid;gap:16px">
            @if (session('status'))
                <div class="au-auth-msg au-auth-msg--success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="au-auth-msg au-auth-msg--error" role="alert">{{ $errors->first() }}</div>
            @endif

            @forelse ($bookings as $b)
                @php
                    $statusLabel = 'Chờ xác nhận';
                    $badgeStyle = 'background:#fef3c7;color:#92400e';
                    if ($b->BookingStatus === 'Cancelled') {
                        $statusLabel = 'Đã huỷ';
                        $badgeStyle = 'background:#fee2e2;color:#991b1b';
                    } elseif ($b->CheckedOutAt) {
                        $statusLabel = 'Đã hoàn tất';
                        $badgeStyle = 'background:#dcfce7;color:#166534';
                    } elseif ($b->CheckedInAt) {
                        $statusLabel = 'Đang lưu trú';
                        $badgeStyle = 'background:#dbeafe;color:#1e40af';
                    } elseif ($b->BookingStatus === 'Confirmed') {
                        $statusLabel = 'Đã xác nhận';
                        $badgeStyle = 'background:#dcfce7;color:#166534';
                    }
                @endphp
                <article class="au-panel" style="margin:0">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px">
                        <div>
                            <small style="color:var(--muted);font-weight:700;letter-spacing:0.06em">ĐƠN #{{ $b->Id }} · {{ date('H:i d/m/Y', strtotime($b->BookedAt)) }}</small>
                            <h2 style="margin:4px 0 0">Phòng {{ $b->RoomNumber }} · {{ $b->RoomTier ?: $b->RoomType }}</h2>
                            <p style="font-size:0.88rem">{{ $b->BranchName ?: $b->Address }}</p>
                        </div>
                        <span class="au-card-badge" style="position:static;{{ $badgeStyle }}">{{ $statusLabel }}</span>
                    </div>

                    <div class="au-services-grid" style="gap:10px;margin-bottom:16px">
                        <div style="padding:10px 14px;border-radius:8px;background:var(--ivory);font-size:0.9rem">
                            <small style="display:block;color:var(--muted)">Nhận → Trả phòng</small>
                            <strong>{{ date('d/m/Y', strtotime($b->CheckInDate)) }} → {{ date('d/m/Y', strtotime($b->CheckOutDate)) }}</strong>
                        </div>
                        <div style="padding:10px 14px;border-radius:8px;background:var(--ivory);font-size:0.9rem">
                            <small style="display:block;color:var(--muted)">Thanh toán ({{ $b->PaymentStatus === 'Paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }})</small>
                            <strong style="color:var(--forest)">{{ number_format((float) $b->TotalAmount, 0, ',', '.') }} ₫</strong>
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:10px">
                        @if ($b->BookingStatus !== 'Cancelled')
                            <a href="{{ route('bookings.invoice', ['booking' => $b->Id]) }}" class="au-btn au-btn--primary">
                                {{ $b->PaymentStatus === 'Paid' ? 'Xem hoá đơn / In PDF' : 'Hoá đơn & VietQR' }} →
                            </a>
                        @endif
                        @if (in_array($b->BookingStatus, ['Pending', 'Confirmed'], true) && !$b->CheckedInAt)
                            <form method="post" action="{{ route('bookings.cancel', ['booking' => $b->Id]) }}" onsubmit="return confirm('Bạn chắc chắn muốn huỷ đơn #{{ $b->Id }}?')">
                                @csrf
                                <button type="submit" class="au-btn au-btn--outline" style="color:#b42318;border-color:#fecdca">Huỷ đặt phòng</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="au-panel" style="text-align:center;padding:48px 24px">
                    <h2>Bạn chưa có đơn đặt phòng nào</h2>
                    <p style="margin:8px 0 20px">Khám phá các chi nhánh Hà Nội, Đà Nẵng, TP. Hồ Chí Minh, Nha Trang và Đà Lạt.</p>
                    <a href="{{ route('rooms.index') }}" class="au-btn au-btn--primary">Tìm phòng ngay →</a>
                </div>
            @endforelse
        </section>
    </div>
</main>
@endsection
