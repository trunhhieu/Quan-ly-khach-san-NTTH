@extends('layouts.client')

@section('title', 'Tra cứu đơn đặt phòng | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div class="au-info-wrap">
        <div style="margin-bottom:28px">
            <p class="au-kicker">Hỗ trợ nhanh 24/7</p>
            <h1 class="au-heading">Tra cứu đơn đặt phòng.</h1>
            <p class="au-sub">Kiểm tra tiến trình xác nhận, chi tiết phòng, dịch vụ và mã thanh toán VietQR của đơn đặt phòng.</p>
        </div>

        <form class="au-search-form" method="get" action="{{ route('bookings.lookup') }}" style="grid-template-columns:0.85fr 1.4fr auto">
            <div class="au-search-field">
                <div class="au-search-field-body">
                    <label for="code">Mã đặt phòng</label>
                    <input type="text" id="code" name="code" value="{{ $codeInput }}" placeholder="VD: 1 hoặc #NTTH-1" required>
                </div>
            </div>
            <div class="au-search-field">
                <div class="au-search-field-body">
                    <label for="contact">Email hoặc Số điện thoại</label>
                    <input type="text" id="contact" name="contact" value="{{ $contactInput }}" placeholder="khachhang@ntth.local hoặc 0912..." required>
                </div>
            </div>
            <button type="submit" class="au-btn au-btn--primary au-search-btn">Tra cứu ngay</button>
        </form>

        @if ($error)
            <div class="au-auth-msg au-auth-msg--error" role="alert" style="margin-top:20px">{{ $error }}</div>
        @endif

        @if ($booking)
            <article class="au-panel" style="margin-top:24px;padding:0;overflow:hidden">
                <div style="padding:22px 26px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
                    <div>
                        <small style="color:var(--muted);font-weight:700;letter-spacing:0.06em">HOÁ ĐƠN #INV-NTTH-{{ str_pad((string) $booking->Id, 5, '0', STR_PAD_LEFT) }}</small>
                        <h2 style="margin:4px 0 0">Phòng {{ $booking->RoomNumber }} · {{ $booking->RoomTier ?: $booking->RoomType }}</h2>
                    </div>
                    @if ($booking->BookingStatus === 'Cancelled')
                        <span class="au-card-badge" style="position:static;background:#fee2e2;color:#991b1b">Đã huỷ</span>
                    @elseif ($booking->PaymentStatus === 'Paid')
                        <span class="au-card-badge" style="position:static;background:#dcfce7;color:#166534">✓ Đã thanh toán</span>
                    @else
                        <span class="au-card-badge" style="position:static;background:#fef3c7;color:#92400e">Chờ thanh toán</span>
                    @endif
                </div>

                @if ($activeStep > 0)
                    <div class="au-stepper" aria-label="Tiến trình đặt phòng">
                        @foreach ([1 => 'Chờ xác nhận', 2 => 'Đã xác nhận', 3 => 'Đang lưu trú', 4 => 'Hoàn tất'] as $num => $label)
                            <div class="au-step {{ $activeStep >= $num ? 'done' : '' }} {{ $activeStep === $num ? 'current' : '' }}">
                                <div class="au-step-dot">{{ $activeStep > $num ? '✓' : $num }}</div>
                                <span>{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div style="padding:24px 26px">
                    <div class="au-services-grid" style="margin-bottom:18px">
                        <div style="padding:14px 16px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                            <small style="display:block;color:var(--muted)">Khách lưu trú</small>
                            <strong>{{ $booking->ContactName ?: $booking->DisplayName ?: $booking->Username ?: 'Khách hàng' }}</strong>
                        </div>
                        <div style="padding:14px 16px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                            <small style="display:block;color:var(--muted)">Chi nhánh</small>
                            <strong>{{ $booking->BranchName ?: $booking->Address }}</strong>
                        </div>
                        <div style="padding:14px 16px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                            <small style="display:block;color:var(--muted)">Nhận / Trả phòng ({{ $nights }} đêm)</small>
                            <strong>{{ date('d/m/Y', strtotime($booking->CheckInDate)) }} → {{ date('d/m/Y', strtotime($booking->CheckOutDate)) }}</strong>
                        </div>
                        <div style="padding:14px 16px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                            <small style="display:block;color:var(--muted)">Tổng thanh toán</small>
                            <strong style="color:var(--forest);font-size:1.15rem">{{ number_format((float) $booking->TotalAmount, 0, ',', '.') }} ₫</strong>
                        </div>
                    </div>

                    @if ($services->count() > 0)
                        <div style="padding:14px 16px;border-radius:10px;background:var(--ivory);border:1px solid var(--line);margin-bottom:18px">
                            <small style="display:block;color:var(--muted);margin-bottom:6px">Dịch vụ đi kèm</small>
                            @foreach ($services as $svc)
                                <div style="display:flex;justify-content:space-between;font-size:0.92rem;margin-top:4px">
                                    <span>{{ $svc->ServiceName }} ({{ (int) $svc->GuestCount }} khách × {{ $nights }} đêm)</span>
                                    <strong>{{ number_format($svc->LineTotal, 0, ',', '.') }} ₫</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($vietQrUrl)
                        <div style="padding:20px;border-radius:12px;border:1.5px dashed var(--gold);background:#fffdf8;display:flex;flex-wrap:wrap;gap:20px;align-items:center">
                            <img src="{{ $vietQrUrl }}" alt="Mã VietQR đơn #{{ $booking->Id }}" style="width:180px;border-radius:10px;border:1px solid var(--line);background:#fff;padding:6px">
                            <div>
                                <h3 style="margin:0 0 6px;color:var(--forest);font-family:var(--font-display);font-size:1.35rem">Thanh toán nhanh qua VietQR</h3>
                                <p style="margin:2px 0;font-size:0.92rem"><strong>{{ $bankInfo['bankName'] }}</strong> · STK: <strong>{{ $bankInfo['accountNo'] }}</strong></p>
                                <p style="margin:2px 0;font-size:0.92rem">Chủ TK: <strong>{{ $bankInfo['accountName'] }}</strong></p>
                                <p style="margin:2px 0;font-size:0.92rem">Số tiền: <strong>{{ number_format((float) $booking->TotalAmount, 0, ',', '.') }} ₫</strong> · Nội dung: <strong>NTTH-{{ $booking->Id }}</strong></p>
                            </div>
                        </div>
                    @endif
                </div>
            </article>
        @elseif (!$error)
            <div class="au-panel" style="margin-top:20px;font-size:0.9rem">
                <strong>Mẹo thử nhanh với dữ liệu mẫu:</strong> nhập mã đơn <code>1</code> + email <code>khachhang@ntth.local</code> (đã hoàn tất), hoặc mã đơn <code>7</code> + email <code>tuankiet@ntth.local</code> (chờ thanh toán có VietQR).
            </div>
        @endif
    </div>
</main>
@endsection
