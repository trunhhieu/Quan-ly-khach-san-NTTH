@extends('layouts.client')

@section('title', 'Phòng ' . $room->RoomNumber . ' · ' . ($room->RoomTier ?: $room->RoomType) . ' | NTTH Stays')

@section('content')
@php
    $dateQuery = ($checkIn && $checkOut) ? ['check_in' => $checkIn, 'check_out' => $checkOut] : [];
    $backRoomsUrl = url('/rooms.html?' . http_build_query(['province' => $room->Province] + $dateQuery));
@endphp
<main class="au-shell au-section">
    <a href="{{ $backRoomsUrl }}" class="au-arrow-link" style="margin-bottom:10px">← Quay lại danh sách phòng {{ $room->Province }}</a>

    <div class="au-section-head" style="margin-bottom:22px">
        <div>
            <p class="au-kicker">{{ $room->BranchName ?: $room->Province }} · {{ $room->Location ?: $room->Address }}</p>
            <h1 class="au-heading">Phòng {{ $room->RoomNumber }} · {{ $room->RoomTier ?: $room->RoomType }}</h1>
        </div>
        <div style="display:flex;align-items:center;gap:12px">
            <span class="au-rating">
                <span class="au-score">{{ number_format($avgRating, 1) }}</span>
                <span>{{ $reviews->count() }} đánh giá</span>
            </span>
        </div>
    </div>

    {{-- Asymmetric 3-photo gallery matching Aurelia hotel page --}}
    <div class="au-gallery">
        <button type="button" class="au-gallery-main" data-lightbox="0" aria-label="Xem ảnh chính">
            <img src="{{ url('/' . ltrim($images[0], '/')) }}" alt="Phòng {{ $room->RoomNumber }}">
        </button>
        <div class="au-gallery-side">
            <button type="button" class="au-gallery-thumb" data-lightbox="1" aria-label="Xem ảnh 2">
                <img src="{{ url('/' . ltrim($images[1] ?? $images[0], '/')) }}" alt="Không gian phòng {{ $room->RoomNumber }}">
            </button>
            <button type="button" class="au-gallery-thumb" data-lightbox="2" aria-label="Xem ảnh 3">
                <img src="{{ url('/' . ltrim($images[2] ?? $images[0], '/')) }}" alt="Tiện nghi phòng {{ $room->RoomNumber }}">
            </button>
        </div>
        <button type="button" class="au-btn au-gallery-btn" data-lightbox="0">Xem gallery ({{ count($images) }} ảnh)</button>
    </div>

    <div class="au-detail-layout">
        <div class="au-detail-main">
            {{-- Description & Amenities --}}
            <section class="au-panel">
                <h2>Không gian &amp; tiện nghi</h2>
                <p>
                    Hạng phòng <strong>{{ $room->RoomTier ?: $room->RoomType }}</strong> tại <strong>{{ $room->BranchName ?: 'NTTH Stays' }}</strong>
                    ({{ $room->Address }}). {{ $room->RoomType === 'Large' ? 'Diện tích rộng rãi, phù hợp cho cặp đôi hoặc gia đình nhỏ.' : 'Thiết kế tinh gọn, ấm cúng, lý tưởng cho chuyến công tác hoặc nghỉ dưỡng.' }}
                    {{ $room->HasBalcony ? 'Phòng sở hữu ban công riêng đón gió và ánh sáng tự nhiên.' : '' }}
                </p>
                <div class="au-perk-chips">
                    <span class="au-perk-chip">✓ {{ $room->RoomType === 'Large' ? 'Phòng rộng (Large)' : 'Phòng tiêu chuẩn (Small)' }}</span>
                    @if ($room->HasBalcony)<span class="au-perk-chip">✓ Ban công riêng</span>@endif
                    <span class="au-perk-chip">✓ Wi-Fi tốc độ cao</span>
                    <span class="au-perk-chip">✓ Điều hoà &amp; Smart TV</span>
                    <span class="au-perk-chip">✓ Hỗ trợ lễ tân 24/7</span>
                    <span class="au-perk-chip">✓ VietQR động</span>
                </div>
            </section>

            {{-- Related Rooms in same branch --}}
            @if ($relatedRooms->count() > 0)
                <section class="au-panel">
                    <h2>Phòng khác tại cùng chi nhánh</h2>
                    <div class="au-related-grid">
                        @foreach ($relatedRooms as $rel)
                            @php
                                $relImg = !empty($rel->ImagePath) ? url('/' . ltrim($rel->ImagePath, '/')) : url('/assets/images/aurelia/room.webp');
                                $relPrice = round((float) ($rel->PricePerNight ?? 0) * (1 - max(0, min(100, (float) ($rel->DiscountPercent ?? 0))) / 100), 0);
                            @endphp
                            <a href="{{ url('/room-detail.html?' . http_build_query(['id' => $rel->Id] + $dateQuery)) }}" class="au-related-card">
                                <img src="{{ $relImg }}" alt="Phòng {{ $rel->RoomNumber }}" loading="lazy">
                                <div>
                                    <strong>Phòng {{ $rel->RoomNumber }} · {{ $rel->RoomTier ?: $rel->RoomType }}</strong>
                                    <span>Từ {{ number_format($relPrice, 0, ',', '.') }} ₫ / đêm</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Reviews --}}
            <section class="au-panel">
                <h2>Đánh giá từ khách lưu trú</h2>
                <span class="au-rating">
                    <span class="au-score">{{ number_format($avgRating, 1) }}</span>
                    <span>{{ $reviews->count() }} đánh giá thực tế</span>
                </span>
                @forelse ($reviews as $rv)
                    <blockquote class="au-review-item">
                        <p>“{{ $rv->Comment }}”</p>
                        <cite>— {{ $rv->DisplayName ?: $rv->Username }} · {{ (int) $rv->Rating }}/5 sao · {{ date('d/m/Y', strtotime($rv->CreatedAt)) }}</cite>
                    </blockquote>
                @empty
                    <p style="margin-top:12px">Chưa có đánh giá cho phòng này. Hãy là người đầu tiên trải nghiệm và chia sẻ cảm nhận!</p>
                @endforelse
            </section>

            {{-- Policies --}}
            <section class="au-panel au-accordion">
                <h2>Thông tin cần biết</h2>
                <details open>
                    <summary>Giờ nhận &amp; trả phòng</summary>
                    <p>Nhận phòng từ 14:00, trả phòng trước 12:00 (giờ Việt Nam).</p>
                </details>
                <details>
                    <summary>Giữ phòng &amp; thanh toán</summary>
                    <p>Đơn đặt được giữ phòng trong 1 giờ để xác nhận. Thanh toán nhanh bằng VietQR động hoặc trực tiếp tại quầy.</p>
                </details>
                <details>
                    <summary>Huỷ đặt phòng &amp; đánh giá</summary>
                    <p>Bạn có thể huỷ đơn trước khi check-in trong mục Lịch sử đặt phòng. Đánh giá mở sau khi hoàn tất thanh toán &amp; check-out.</p>
                </details>
            </section>
        </div>

        {{-- Sticky Booking Card --}}
        <aside class="au-panel au-detail-aside">
            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:8px;margin-bottom:14px">
                <div>
                    @if ($discount > 0)
                        <s style="color:var(--muted);font-size:0.86rem;display:block">{{ number_format($basePrice, 0, ',', '.') }} ₫</s>
                    @endif
                    <strong style="font-family:var(--font-sans);font-size:1.75rem;font-weight:700;font-variant-numeric:tabular-nums;color:var(--forest)">{{ number_format($nightPrice, 0, ',', '.') }} ₫</strong>
                    <span style="color:var(--muted);font-size:0.86rem"> / đêm</span>
                </div>
                @if ($discount > 0)
                    <span class="au-card-badge" style="position:static">Giảm {{ (int) $discount }}%</span>
                @endif
            </div>

            @if ($errors->any())
                <div class="au-auth-msg au-auth-msg--error" role="alert" style="margin-bottom:12px">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="post" action="{{ route('rooms.book') }}" id="auBookingForm" style="display:grid;gap:10px">
                @csrf
                <input type="hidden" name="room_id" value="{{ $room->Id }}">

                <div class="au-date-pair">
                    <label style="font-size:0.78rem;font-weight:700;display:grid;gap:4px">
                        Nhận phòng
                        <input type="date" id="bkCheckIn" name="check_in" class="au-field" min="{{ date('Y-m-d') }}" value="{{ old('check_in', $checkIn) }}" required>
                    </label>
                    <label style="font-size:0.78rem;font-weight:700;display:grid;gap:4px">
                        Trả phòng
                        <input type="date" id="bkCheckOut" name="check_out" class="au-field" min="{{ date('Y-m-d', strtotime('+1 day')) }}" value="{{ old('check_out', $checkOut) }}" required>
                    </label>
                </div>

                <label style="font-size:0.8rem;font-weight:700;display:grid;gap:4px">
                    Họ tên khách
                    <input type="text" name="contact_name" class="au-field" value="{{ old('contact_name', session('username', '')) }}" placeholder="Nguyễn Minh Anh" required>
                </label>
                <div class="au-date-pair">
                    <label style="font-size:0.78rem;font-weight:700;display:grid;gap:4px">
                        Email liên hệ
                        <input type="email" name="contact_email" class="au-field" value="{{ old('contact_email', session('email', '')) }}" placeholder="ban@email.com" required>
                    </label>
                    <label style="font-size:0.78rem;font-weight:700;display:grid;gap:4px">
                        Số điện thoại
                        <input type="tel" name="contact_phone" class="au-field" value="{{ old('contact_phone') }}" placeholder="0912345678" required>
                    </label>
                </div>

                @if ($services->count() > 0)
                    <fieldset style="border:0;padding:4px 0 0;margin:0;display:grid;gap:6px">
                        <legend style="font-size:0.78rem;font-weight:700;margin-bottom:4px">Dịch vụ đi kèm (tuỳ chọn)</legend>
                        <div class="au-services-compact">
                            @foreach ($services->take(4) as $svc)
                                <label class="au-service-opt">
                                    <span style="display:flex;align-items:center;gap:6px">
                                        <input type="checkbox" name="service_ids[]" value="{{ $svc->Id }}" data-price="{{ (float) $svc->EffectivePrice }}" @checked(in_array($svc->Id, array_map('intval', old('service_ids', [])), true))>
                                        <span>{{ $svc->ServiceName }}</span>
                                    </span>
                                    <strong style="color:var(--forest);padding-left:22px">+{{ number_format((float) $svc->EffectivePrice, 0, ',', '.') }}đ</strong>
                                </label>
                            @endforeach
                        </div>
                        <label style="font-size:0.78rem;font-weight:600;display:flex;align-items:center;justify-content:space-between;margin-top:2px">
                            Số khách dùng dịch vụ
                            <input type="number" id="bkGuests" name="service_guests" min="1" max="6" value="{{ old('service_guests', 1) }}" class="au-field" style="width:68px;min-height:34px;padding:4px 8px;text-align:center">
                        </label>
                    </fieldset>
                @endif

                <div class="au-price-box" id="auPriceBox" data-night-price="{{ $nightPrice }}">
                    <div class="au-price-row"><span id="bkNightsLabel">Tiền phòng (2 đêm)</span><span id="bkRoomSum">{{ number_format($nightPrice * 2, 0, ',', '.') }} ₫</span></div>
                    <div class="au-price-row"><span>Dịch vụ đi kèm</span><span id="bkSvcSum">0 ₫</span></div>
                    <div class="au-price-row total"><span>Tạm tính</span><span id="bkTotal">{{ number_format($nightPrice * 2, 0, ',', '.') }} ₫</span></div>
                </div>

                <button type="submit" id="bkSubmitBtn" class="au-btn au-btn--primary" style="width:100%;min-height:48px">Đặt phòng &amp; nhận mã VietQR →</button>
            </form>
        </aside>
    </div>
</main>

<dialog class="au-lightbox" id="auLightbox" aria-label="Thư viện ảnh phòng">
    <img id="auLightboxImg" src="{{ url('/' . ltrim($images[0], '/')) }}" alt="Ảnh phòng {{ $room->RoomNumber }}">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;gap:10px">
        <button type="button" class="au-btn au-btn--outline" id="auLbPrev">← Trước</button>
        <span id="auLbCount" style="font-size:0.9rem;color:var(--muted)">1 / {{ count($images) }}</span>
        <button type="button" class="au-btn au-btn--outline" id="auLbNext">Tiếp →</button>
        <button type="button" class="au-btn au-btn--primary" id="auLbClose">Đóng</button>
    </div>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    // 1. Gallery lightbox
    const images = @json(array_map(fn($p) => url('/' . ltrim($p, '/')), $images));
    const dialog = document.getElementById('auLightbox');
    const lbImg = document.getElementById('auLightboxImg');
    const lbCount = document.getElementById('auLbCount');
    let idx = 0;
    const renderLb = () => {
        if (!lbImg || !lbCount) return;
        lbImg.src = images[idx];
        lbCount.textContent = `${idx + 1} / ${images.length}`;
    };
    document.querySelectorAll('[data-lightbox]').forEach(btn => {
        btn.addEventListener('click', () => {
            idx = Number(btn.dataset.lightbox) || 0;
            renderLb();
            dialog?.showModal();
        });
    });
    document.getElementById('auLbPrev')?.addEventListener('click', () => { idx = (idx + images.length - 1) % images.length; renderLb(); });
    document.getElementById('auLbNext')?.addEventListener('click', () => { idx = (idx + 1) % images.length; renderLb(); });
    document.getElementById('auLbClose')?.addEventListener('click', () => dialog?.close());
    dialog?.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });

    // 2. Live price estimator
    const box = document.getElementById('auPriceBox');
    const bkForm = box?.closest('form');
    const bkBtn = document.getElementById('bkSubmitBtn');
    bkForm?.addEventListener('submit', () => {
        if (bkBtn) {
            bkBtn.disabled = true;
            bkBtn.textContent = 'Đang xử lý đặt phòng…';
        }
    });
    const nightPrice = Number(box?.dataset.nightPrice || 0);
    const inEl = document.getElementById('bkCheckIn');
    const outEl = document.getElementById('bkCheckOut');
    const guestsEl = document.getElementById('bkGuests');
    const svcChecks = document.querySelectorAll('input[name="service_ids[]"]');
    const fmt = n => new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(Math.round(n)) + ' ₫';

    const recalc = () => {
        const d1 = Date.parse(inEl?.value || '');
        const d2 = Date.parse(outEl?.value || '');
        const nights = (d1 && d2 && d2 > d1) ? Math.round((d2 - d1) / 86400000) : 1;
        const guests = Math.max(1, Number(guestsEl?.value || 1));
        let svcPerNight = 0;
        svcChecks.forEach(c => { if (c.checked) svcPerNight += Number(c.dataset.price || 0); });
        const roomSum = nightPrice * nights;
        const svcSum = svcPerNight * guests * nights;
        document.getElementById('bkNightsLabel').textContent = `Tiền phòng (${nights} đêm)`;
        document.getElementById('bkRoomSum').textContent = fmt(roomSum);
        document.getElementById('bkSvcSum').textContent = fmt(svcSum);
        document.getElementById('bkTotal').textContent = fmt(roomSum + svcSum);
    };
    [inEl, outEl, guestsEl].forEach(el => el?.addEventListener('change', recalc));
    svcChecks.forEach(el => el.addEventListener('change', recalc));
    recalc();
})();
</script>
@endpush
