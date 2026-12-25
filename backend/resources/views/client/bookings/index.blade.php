@extends('layouts.client')

@section('title', ($activeTab === 'lookup' ? 'Tra cứu đơn' : 'Lịch sử đặt phòng') . ' | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:28px">
        <p class="au-kicker">Tài khoản NTTH</p>
        <h1 class="au-heading">{{ $activeTab === 'lookup' ? 'Tra cứu đơn đặt phòng.' : 'Lịch sử đặt phòng.' }}</h1>
        <p class="au-sub">Theo dõi trạng thái xác nhận, xem hoá đơn điện tử PDF và mã thanh toán VietQR.</p>
    </div>

    <div class="au-search-layout" style="margin-top:0">
        <nav class="au-filter-panel" aria-label="Menu tài khoản" style="display:grid;gap:8px">
            <a href="{{ route('bookings.index') }}" class="au-btn au-btn--primary" style="justify-content:flex-start">Lịch sử đặt phòng</a>
            <a href="{{ route('profile.show') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Hồ sơ cá nhân</a>
            <a href="{{ route('profile.password') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Đổi mật khẩu</a>
        </nav>

        <section style="display:grid;gap:16px">
            @if ($activeTab === 'lookup')
                {{-- INLINE LOOKUP PANEL --}}
                <form method="get" action="{{ route('bookings.index') }}" class="au-panel" style="margin:0;padding:18px;display:grid;grid-template-columns:0.9fr 1.35fr auto;gap:10px;align-items:end">
                    <input type="hidden" name="tab" value="lookup">
                    <label style="display:grid;gap:5px;font-size:0.8rem;font-weight:700;color:var(--muted)">
                        Mã đặt phòng
                        <input type="text" name="code" class="au-field" value="{{ $lookupCode }}" placeholder="VD: 1 hoặc #NTTH-1" required>
                    </label>
                    <label style="display:grid;gap:5px;font-size:0.8rem;font-weight:700;color:var(--muted)">
                        Email hoặc Số điện thoại
                        <input type="text" name="contact" class="au-field" value="{{ $lookupContact ?: session('email', '') }}" placeholder="khachhang@ntth.local hoặc 0912..." required>
                    </label>
                    <button type="submit" class="au-btn au-btn--primary" style="min-height:44px">Tra cứu ngay</button>
                </form>

                @if ($lookupError)
                    <div class="au-auth-msg au-auth-msg--error" role="alert">{{ $lookupError }}</div>
                @endif

                @if ($lookupBooking)
                    <article class="au-panel" style="margin:0;padding:0;overflow:hidden">
                        <div style="padding:20px 24px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
                            <div>
                                <small style="color:var(--muted);font-weight:700;letter-spacing:0.06em">HOÁ ĐƠN #INV-NTTH-{{ str_pad((string) $lookupBooking->Id, 5, '0', STR_PAD_LEFT) }}</small>
                                <h2 style="margin:4px 0 0">Phòng {{ $lookupBooking->RoomNumber }} · {{ $lookupBooking->RoomTier ?: $lookupBooking->RoomType }}</h2>
                            </div>
                            @if ($lookupBooking->BookingStatus === 'Cancelled')
                                <span class="au-card-badge" style="position:static;background:#fee2e2;color:#991b1b">Đã huỷ</span>
                            @elseif ($lookupBooking->PaymentStatus === 'Paid')
                                <span class="au-card-badge" style="position:static;background:#dcfce7;color:#166534">✓ Đã thanh toán</span>
                            @else
                                <span class="au-card-badge" style="position:static;background:#fef3c7;color:#92400e">Chờ thanh toán</span>
                            @endif
                        </div>

                        @if ($lookupActiveStep > 0)
                            <div class="au-stepper" aria-label="Tiến trình đặt phòng">
                                @foreach ([1 => 'Chờ xác nhận', 2 => 'Đã xác nhận', 3 => 'Đang lưu trú', 4 => 'Hoàn tất'] as $num => $label)
                                    <div class="au-step {{ $lookupActiveStep >= $num ? 'done' : '' }} {{ $lookupActiveStep === $num ? 'current' : '' }}">
                                        <div class="au-step-dot">{{ $lookupActiveStep > $num ? '✓' : $num }}</div>
                                        <span>{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div style="padding:22px 24px">
                            <div class="au-services-grid" style="margin-bottom:16px;gap:12px">
                                <div style="padding:12px 14px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                                    <small style="display:block;color:var(--muted)">Khách lưu trú</small>
                                    <strong>{{ $lookupBooking->ContactName ?: $lookupBooking->DisplayName ?: $lookupBooking->Username }}</strong>
                                </div>
                                <div style="padding:12px 14px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                                    <small style="display:block;color:var(--muted)">Chi nhánh</small>
                                    <strong>{{ $lookupBooking->BranchName ?: $lookupBooking->Address }}</strong>
                                </div>
                                <div style="padding:12px 14px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                                    <small style="display:block;color:var(--muted)">Nhận / Trả phòng ({{ $lookupNights }} đêm)</small>
                                    <strong>{{ date('d/m/Y', strtotime($lookupBooking->CheckInDate)) }} → {{ date('d/m/Y', strtotime($lookupBooking->CheckOutDate)) }}</strong>
                                </div>
                                <div style="padding:12px 14px;border-radius:10px;background:var(--ivory);border:1px solid var(--line)">
                                    <small style="display:block;color:var(--muted)">Tổng thanh toán</small>
                                    <strong style="color:var(--forest);font-size:1.1rem">{{ number_format((float) $lookupBooking->TotalAmount, 0, ',', '.') }} ₫</strong>
                                </div>
                            </div>

                            @if ($lookupServices->count() > 0)
                                <div style="padding:12px 14px;border-radius:10px;background:var(--ivory);border:1px solid var(--line);margin-bottom:16px">
                                    <small style="display:block;color:var(--muted);margin-bottom:4px">Dịch vụ đi kèm</small>
                                    @foreach ($lookupServices as $svc)
                                        <div style="display:flex;justify-content:space-between;font-size:0.9rem;margin-top:3px">
                                            <span>{{ $svc->ServiceName }} ({{ (int) $svc->GuestCount }} khách × {{ $lookupNights }} đêm)</span>
                                            <strong>{{ number_format($svc->LineTotal, 0, ',', '.') }} ₫</strong>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($vietQrUrl)
                                <div style="padding:18px;border-radius:12px;border:1.5px dashed var(--gold);background:#fffdf8;display:flex;flex-wrap:wrap;gap:18px;align-items:center">
                                    <img src="{{ $vietQrUrl }}" alt="Mã VietQR đơn #{{ $lookupBooking->Id }}" style="width:168px;border-radius:10px;border:1px solid var(--line);background:#fff;padding:6px">
                                    <div>
                                        <h3 style="margin:0 0 6px;color:var(--forest);font-family:var(--font-display);font-size:1.3rem">Thanh toán nhanh qua VietQR</h3>
                                        <p style="margin:2px 0;font-size:0.9rem"><strong>{{ $bankInfo['bankName'] }}</strong> · STK: <strong>{{ $bankInfo['accountNo'] }}</strong></p>
                                        <p style="margin:2px 0;font-size:0.9rem">Số tiền: <strong>{{ number_format((float) $lookupBooking->TotalAmount, 0, ',', '.') }} ₫</strong> · Nội dung: <strong>NTTH-{{ $lookupBooking->Id }}</strong></p>
                                    </div>
                                </div>
                            @endif

                            @if ($lookupBooking->BookingStatus !== 'Cancelled')
                                <div style="margin-top:16px">
                                    <a href="{{ route('bookings.invoice', ['booking' => $lookupBooking->Id]) }}" class="au-btn au-btn--primary">Mở hoá đơn đầy đủ / In PDF →</a>
                                </div>
                            @endif
                        </div>
                    </article>
                @endif
            @else
                {{-- HISTORY LIST PANEL --}}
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
                            @if (!empty($b->CanReview))
                                <button
                                    type="button"
                                    class="au-btn au-btn--outline"
                                    data-review-open
                                    data-booking-id="{{ $b->Id }}"
                                    data-room-label="Phòng {{ $b->RoomNumber }} · {{ $b->BranchName ?: $b->Address }}"
                                    data-rating="{{ $b->ReviewRating ?? 5 }}"
                                    data-comment="{{ $b->ReviewComment ?? '' }}"
                                >
                                    {{ $b->ReviewRating ? '★ Sửa đánh giá (' . $b->ReviewRating . '/5)' : '★ Đánh giá phòng' }}
                                </button>
                            @endif
                            @if (in_array($b->BookingStatus, ['Pending', 'Confirmed'], true) && $b->PaymentStatus !== 'Paid' && !$b->CheckedInAt)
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
            @endif
        </section>
    </div>
</main>

<dialog id="auReviewDialog" style="width:min(480px,calc(100% - 28px));border:1px solid var(--line);border-radius:16px;padding:0;background:#fff;box-shadow:0 24px 64px rgba(17,47,40,0.22)">
    <form method="post" id="auReviewForm" style="padding:24px;display:grid;gap:14px">
        @csrf
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
            <div>
                <p class="au-kicker" style="margin-bottom:4px">Chia sẻ trải nghiệm</p>
                <h2 style="margin:0;color:var(--forest);font-family:var(--font-display);font-size:1.45rem" id="auReviewTitle">Đánh giá phòng</h2>
                <small id="auReviewRoom" style="color:var(--muted)"></small>
            </div>
            <button type="button" class="au-icon-btn" id="auReviewClose" aria-label="Đóng">×</button>
        </div>

        <div style="display:grid;gap:6px">
            <label for="auReviewRating" style="font-size:0.82rem;font-weight:700;color:var(--ink)">Số sao</label>
            <select id="auReviewRating" name="rating" class="au-field" required>
                <option value="5">★★★★★ — Tuyệt vời (5/5)</option>
                <option value="4">★★★★☆ — Rất tốt (4/5)</option>
                <option value="3">★★★☆☆ — Hài lòng (3/5)</option>
                <option value="2">★★☆☆☆ — Cần cải thiện (2/5)</option>
                <option value="1">★☆☆☆☆ — Không hài lòng (1/5)</option>
            </select>
        </div>

        <div style="display:grid;gap:6px">
            <label for="auReviewComment" style="font-size:0.82rem;font-weight:700;color:var(--ink)">Nhận xét của bạn</label>
            <textarea id="auReviewComment" name="comment" rows="4" maxlength="2000" class="au-field" placeholder="Chia sẻ cảm nhận về phòng, vệ sinh và dịch vụ..." required style="min-height:110px;padding:12px;resize:vertical"></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px">
            <button type="button" class="au-btn au-btn--outline" id="auReviewCancel">Huỷ</button>
            <button type="submit" class="au-btn au-btn--primary" id="auReviewSubmit">Lưu đánh giá</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('auReviewDialog');
    const form = document.getElementById('auReviewForm');
    const roomEl = document.getElementById('auReviewRoom');
    const titleEl = document.getElementById('auReviewTitle');
    const ratingEl = document.getElementById('auReviewRating');
    const commentEl = document.getElementById('auReviewComment');
    const submitBtn = document.getElementById('auReviewSubmit');
    const baseUrl = @json(url('/my-bookings'));

    document.querySelectorAll('[data-review-open]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.bookingId;
            form.action = `${baseUrl}/${id}/review`;
            titleEl.textContent = `Đánh giá đơn #${id}`;
            roomEl.textContent = btn.dataset.roomLabel || '';
            ratingEl.value = btn.dataset.rating || '5';
            commentEl.value = btn.dataset.comment || '';
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Lưu đánh giá'; }
            dialog?.showModal();
        });
    });

    const close = () => dialog?.close();
    document.getElementById('auReviewClose')?.addEventListener('click', close);
    document.getElementById('auReviewCancel')?.addEventListener('click', close);
    dialog?.addEventListener('click', (e) => { if (e.target === dialog) close(); });
    form?.addEventListener('submit', () => {
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Đang lưu…'; }
    });
})();
</script>
@endpush
@endsection
