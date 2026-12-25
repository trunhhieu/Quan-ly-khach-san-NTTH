@extends('layouts.client')

@section('title', 'Tìm phòng | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:24px">
        <p class="au-kicker">Khám phá bộ sưu tập</p>
        <h1 class="au-heading">{{ $filters['province'] !== '' ? 'Lưu trú tại ' . $filters['province'] : 'Tìm kỳ nghỉ tiếp theo.' }}</h1>
        <p class="au-sub">Những không gian tinh tuyển tại 5 thành phố lớn, kiểm tra phòng trống và giá ưu đãi theo thời gian thực.</p>
    </div>

    <form class="au-search-form" action="{{ url('/rooms.html') }}" method="get">
        <div class="au-search-field">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <div class="au-search-field-body">
                <label for="auProvince">Điểm đến</label>
                <input id="auProvince" name="province" type="text" list="auProvinceList" value="{{ $filters['province'] }}" placeholder="Tất cả chi nhánh" autocomplete="off">
                <datalist id="auProvinceList">
                    @foreach ($provinces as $p)
                        <option value="{{ $p }}"></option>
                    @endforeach
                </datalist>
            </div>
        </div>
        <div class="au-search-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
            <div class="au-search-field-body">
                <label for="auCheckIn">Nhận phòng</label>
                <input id="auCheckIn" name="check_in" type="date" min="{{ date('Y-m-d') }}" value="{{ $filters['check_in'] }}">
            </div>
        </div>
        <div class="au-search-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
            <div class="au-search-field-body">
                <label for="auCheckOut">Trả phòng</label>
                <input id="auCheckOut" name="check_out" type="date" min="{{ date('Y-m-d') }}" value="{{ $filters['check_out'] }}">
            </div>
        </div>
        <button type="submit" class="au-btn au-btn--primary au-search-btn">Tìm phòng</button>
    </form>

    <div class="au-search-layout">
        <aside class="au-filter-panel">
            <form method="get" action="{{ url('/rooms.html') }}">
                <input type="hidden" name="province" value="{{ $filters['province'] }}">
                <input type="hidden" name="check_in" value="{{ $filters['check_in'] }}">
                <input type="hidden" name="check_out" value="{{ $filters['check_out'] }}">

                <div class="au-filter-head">
                    <h2>Bộ lọc</h2>
                    <a href="{{ url('/rooms.html') }}" style="font-size:0.84rem;color:var(--forest);font-weight:600">Đặt lại</a>
                </div>

                <div>
                    <label for="sortSelect" style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:6px">Sắp xếp theo</label>
                    <select id="sortSelect" name="sort" class="au-field">
                        <option value="popular" @selected($filters['sort'] === 'popular')>Phổ biến nhất</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Giá thấp đến cao</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Giá cao đến thấp</option>
                    </select>
                </div>

                <fieldset class="au-filter-group">
                    <legend>Khoảng giá / đêm</legend>
                    <div style="display:flex;justify-content:space-between;font-size:0.84rem;color:var(--forest);font-weight:600;margin-bottom:6px">
                        <span>Tối đa:</span>
                        <span id="auMaxPriceLabel">{{ number_format($filters['max_price'] ?? 4000000, 0, ',', '.') }} ₫</span>
                    </div>
                    <input
                        type="range"
                        id="auMaxPriceRange"
                        min="500000"
                        max="4000000"
                        step="100000"
                        value="{{ $filters['max_price'] ?? 4000000 }}"
                        class="au-range"
                        aria-label="Giá tối đa mỗi đêm"
                    >
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px">
                        <input type="number" name="min_price" min="0" step="100000" class="au-field" value="{{ $filters['min_price'] ?? '' }}" placeholder="Từ (₫)" style="min-height:38px;padding:6px 10px;font-size:0.84rem">
                        <input type="number" id="auMaxPriceInput" name="max_price" min="0" step="100000" class="au-field" value="{{ $filters['max_price'] ?? '' }}" placeholder="Đến (₫)" style="min-height:38px;padding:6px 10px;font-size:0.84rem">
                    </div>
                </fieldset>

                <fieldset class="au-filter-group">
                    <legend>Hạng phòng</legend>
                    <select name="tier" class="au-field">
                        <option value="">Tất cả hạng phòng</option>
                        @foreach (['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng'] as $tier)
                            <option value="{{ $tier }}" @selected($filters['tier'] === $tier)>{{ $tier }}</option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="au-filter-group">
                    <legend>Loại phòng</legend>
                    <label class="au-check"><input type="radio" name="room_size" value="" @checked($filters['room_size'] === '')> Tất cả</label>
                    <label class="au-check"><input type="radio" name="room_size" value="Small" @checked($filters['room_size'] === 'Small')> Phòng tiêu chuẩn (Nhỏ)</label>
                    <label class="au-check"><input type="radio" name="room_size" value="Large" @checked($filters['room_size'] === 'Large')> Phòng rộng (Lớn)</label>
                </fieldset>

                <fieldset class="au-filter-group">
                    <legend>Tiện nghi</legend>
                    <label class="au-check"><input type="checkbox" name="balcony" value="1" @checked($filters['balcony'])> Có ban công</label>
                    <label class="au-check"><input type="checkbox" name="discount" value="1" @checked($filters['discount'])> Đang có ưu đãi</label>
                </fieldset>

                <button type="submit" class="au-btn au-btn--primary" style="width:100%;margin-top:18px">Áp dụng bộ lọc</button>
            </form>
        </aside>

        <section>
            <div class="au-results-bar">
                <p style="margin:0;font-weight:600;color:var(--forest)">Tìm thấy {{ count($rooms) }} phòng phù hợp</p>
                @if ($filters['check_in'] && $filters['check_out'])
                    <p style="margin:0;font-size:0.86rem;color:var(--muted)">
                        {{ date('d/m/Y', strtotime($filters['check_in'])) }} – {{ date('d/m/Y', strtotime($filters['check_out'])) }}
                    </p>
                @endif
            </div>

            <div class="au-results-list">
                @forelse ($rooms as $idx => $room)
                    @php
                        $fallback = ['room.webp', 'suite.webp', 'alpine-room.webp', 'coast-room.webp', 'kyoto-room.webp', 'riad-room.webp'];
                        $imgUrl = !empty($room->ImagePath) ? url('/' . ltrim($room->ImagePath, '/')) : url('/assets/images/aurelia/' . $fallback[$idx % count($fallback)]);
                        $detailUrl = url('/room-detail.html?id=' . $room->Id . ($filters['check_in'] && $filters['check_out'] ? '&check_in=' . urlencode($filters['check_in']) . '&check_out=' . urlencode($filters['check_out']) : ''));
                        $discount = max(0, min(100, (float) ($room->DiscountPercent ?? 0)));
                        $basePrice = (float) ($room->PricePerNight ?? 0);
                        $finalPrice = round($basePrice * (1 - $discount / 100), 0);
                    @endphp
                    <article class="au-card au-card--horizontal">
                        <a href="{{ $detailUrl }}" class="au-card-media">
                            <img src="{{ $imgUrl }}" alt="Phòng {{ $room->RoomNumber }} - {{ $room->RoomTier }}" loading="lazy" decoding="async">
                            @if ($discount > 0)
                                <span class="au-card-badge">Giảm {{ (int) $discount }}%</span>
                            @elseif ($room->HasBalcony)
                                <span class="au-card-badge">Ban công</span>
                            @endif
                        </a>
                        <div class="au-card-body">
                            <p class="au-card-place">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                {{ $room->Province }} · {{ $room->Location ?: $room->Address }}
                            </p>
                            <h3 class="au-card-title">Phòng {{ $room->RoomNumber }} · {{ $room->RoomTier ?: $room->RoomType }}</h3>
                            <span class="au-rating">
                                <span class="au-score">{{ number_format(9.2 + ($room->Id % 6) * 0.1, 1) }}</span>
                                <span>{{ (int) $room->CompletedBookingCount }} lượt lưu trú</span>
                            </span>
                            <p class="au-card-perks">
                                {{ $room->RoomType === 'Large' ? 'Phòng rộng' : 'Phòng tiêu chuẩn' }}
                                {{ $room->HasBalcony ? ' · Ban công riêng' : '' }}
                                · Wi-Fi · Hỗ trợ 24/7
                            </p>
                            <div class="au-card-foot">
                                <p class="au-card-price">
                                    @if ($discount > 0 && $basePrice > 0)
                                        <s style="margin-right:6px">{{ number_format($basePrice, 0, ',', '.') }} ₫</s>
                                    @endif
                                    <strong>{{ $finalPrice > 0 ? number_format($finalPrice, 0, ',', '.') . ' ₫' : 'Liên hệ' }}</strong>
                                    @if ($finalPrice > 0) / đêm @endif
                                </p>
                                <a href="{{ $detailUrl }}" class="au-btn au-btn--primary">Xem &amp; đặt phòng →</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="au-panel" style="text-align:center;padding:48px 24px">
                        <h2>Không tìm thấy phòng phù hợp</h2>
                        <p style="margin:8px 0 20px">Hãy thử đổi khoảng ngày, chọn thành phố khác hoặc xoá bớt bộ lọc.</p>
                        <a href="{{ url('/rooms.html') }}" class="au-btn au-btn--outline">Xem tất cả phòng</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</main>
@endsection

@push('scripts')
<script>
(() => {
    const range = document.getElementById('auMaxPriceRange');
    const input = document.getElementById('auMaxPriceInput');
    const label = document.getElementById('auMaxPriceLabel');
    if (!range || !input || !label) return;
    const fmt = v => new Intl.NumberFormat('vi-VN').format(Number(v) || 0) + ' ₫';
    range.addEventListener('input', () => {
        input.value = range.value;
        label.textContent = fmt(range.value);
    });
    input.addEventListener('input', () => {
        const val = Number(input.value);
        if (val > 0) {
            range.value = Math.min(4000000, Math.max(500000, val));
            label.textContent = fmt(val);
        } else {
            range.value = 4000000;
            label.textContent = fmt(4000000);
        }
    });
})();
</script>
@endpush
