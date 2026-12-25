@extends('layouts.client')

@section('title', 'NTTH Stays — Khám phá kỳ nghỉ hoàn hảo')

@php
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $inThreeDays = date('Y-m-d', strtotime('+3 days'));
    $destinations = [
        ['name' => 'Đà Nẵng', 'country' => 'Miền Trung', 'photo' => 'amalfi.webp', 'desc' => 'Bờ biển Mỹ Khê rực nắng và những buổi tối thư thái bên sóng biển.'],
        ['name' => 'Đà Lạt', 'country' => 'Tây Nguyên', 'photo' => 'alps.webp', 'desc' => 'Rừng thông, sương sớm và không khí se lạnh yên bình.'],
        ['name' => 'Hà Nội', 'country' => 'Miền Bắc', 'photo' => 'kyoto.webp', 'desc' => 'Nét duyên cổ kính, ẩm thực tinh tế và nhịp sống thanh lịch.'],
        ['name' => 'Nha Trang', 'country' => 'Duyên hải Nam Trung Bộ', 'photo' => 'marrakech.webp', 'desc' => 'Vịnh xanh ngọc bích, hồ bơi vô cực và nắng ấm quanh năm.'],
    ];
    $journal = [
        ['kicker' => 'Ghi chép · Đà Nẵng', 'title' => 'Một cuối tuần chậm rãi bên bờ biển', 'photo' => 'amalfi.webp', 'province' => 'Đà Nẵng'],
        ['kicker' => 'Ghi chép · Đà Lạt', 'title' => 'Săn mây và tận hưởng góc yên giữa đồi thông', 'photo' => 'alps.webp', 'province' => 'Đà Lạt'],
        ['kicker' => 'Ghi chép · Hà Nội', 'title' => 'Hà Nội qua từng góc phố và hương trà sáng', 'photo' => 'kyoto.webp', 'province' => 'Hà Nội'],
    ];
    $testimonials = count($reviews ?? []) > 0
        ? $reviews
        : [
            ['quote' => 'Không gian tinh tế, phòng sạch đẹp và đội ngũ nhân viên luôn hỗ trợ tận tâm từ lúc nhận đến lúc trả phòng.', 'name' => 'Nguyễn Minh Anh', 'place' => 'Lưu trú tại NTTH Hà Nội'],
            ['quote' => 'Chỉ vài bước ra biển Mỹ Khê, ban công đón bình minh tuyệt vời, bữa sáng buffet đa dạng.', 'name' => 'Trần Tuấn Kiệt', 'place' => 'Lưu trú tại NTTH Đà Nẵng'],
            ['quote' => 'Không khí se lạnh, sáng mở cửa thấy sương mù trên đồi thông rất thư giãn. Chắc chắn sẽ quay lại.', 'name' => 'Vũ Hoàng Anh', 'place' => 'Lưu trú tại NTTH Đà Lạt'],
        ];
@endphp

@section('content')
<main>
    {{-- 1. HERO --}}
    <section class="au-hero" aria-label="Giới thiệu NTTH Stays">
        <img class="au-hero-img" src="{{ url('/assets/images/aurelia/como.webp') }}" alt="Không gian nghỉ dưỡng NTTH Stays" fetchpriority="high" decoding="async">
        <div class="au-hero-scrim" aria-hidden="true"></div>
        <div class="au-shell au-hero-content">
            <p class="au-hero-eyebrow">Nghệ thuật nghỉ dưỡng tinh tế</p>
            <h1 class="au-hero-title">Khám phá kỳ nghỉ<br><em>Hoàn hảo của bạn.</em></h1>
            <p class="au-hero-subtitle">Những khách sạn và khu nghỉ dưỡng được tuyển chọn kỹ lưỡng tại 5 điểm đến biểu tượng khắp Việt Nam.</p>
            <a href="{{ url('/rooms.html?province=' . rawurlencode('Đà Nẵng')) }}" class="au-hero-location">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                Đà Nẵng · Nha Trang · Đà Lạt
            </a>
        </div>
    </section>

    {{-- 2. FLOATING SEARCH WIDGET --}}
    <div class="au-shell au-search-wrap">
        <form class="au-search-form" action="{{ url('/rooms.html') }}" method="get">
            <div class="au-search-field">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <div class="au-search-field-body">
                    <label for="auProvince">Điểm đến</label>
                    <input id="auProvince" name="province" type="text" list="auProvinceList" placeholder="Bạn muốn đến đâu?" autocomplete="off" required>
                    <datalist id="auProvinceList">
                        @foreach ($provinces as $p)
                            <option value="{{ $p }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
            <div class="au-search-field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
                <div class="au-search-field-body">
                    <label for="auCheckIn">Nhận phòng</label>
                    <input id="auCheckIn" name="check_in" type="date" min="{{ date('Y-m-d') }}" value="{{ $tomorrow }}" required>
                </div>
            </div>
            <div class="au-search-field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
                <div class="au-search-field-body">
                    <label for="auCheckOut">Trả phòng</label>
                    <input id="auCheckOut" name="check_out" type="date" min="{{ $tomorrow }}" value="{{ $inThreeDays }}" required>
                </div>
            </div>
            <button type="submit" class="au-btn au-btn--primary au-search-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                Tìm phòng
            </button>
        </form>
    </div>

    {{-- 3. TRUST STRIP --}}
    <div class="au-shell">
        <div class="au-trust">
            <div class="au-trust-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2c0 6 4 10 10 10-6 0-10 4-10 10 0-6-4-10-10-10 6 0 10-4 10-10Z"/></svg>
                <span>Không gian tuyển chọn</span>
            </div>
            <div class="au-trust-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-3 7-10V5l-7-3-7 3v7c0 7 7 10 7 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                <span>Giá minh bạch &amp; VietQR động</span>
            </div>
            <div class="au-trust-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-2a9 9 0 0 1 18 0v4a5 5 0 0 1-5 5h-3"/><rect x="3" y="12" width="4" height="6" rx="1"/><rect x="17" y="12" width="4" height="6" rx="1"/></svg>
                <span>Hỗ trợ tận tâm 24/7</span>
            </div>
        </div>
    </div>

    {{-- 4. DESTINATION EDIT --}}
    <section id="destinations" class="au-shell au-section">
        <div class="au-section-head">
            <div>
                <p class="au-kicker">Gợi ý điểm đến</p>
                <h2 class="au-heading">Những nơi đáng để dừng chân.</h2>
                <p class="au-sub">Từ bờ biển ngập nắng đến những đồi thông yên tĩnh, chọn điểm đến cho chuyến đi tiếp theo của bạn.</p>
            </div>
            <a href="{{ route('rooms.index') }}" class="au-arrow-link">Khám phá tất cả →</a>
        </div>
        <div class="au-dest-grid">
            @foreach ($destinations as $dest)
                <a href="{{ url('/rooms.html?province=' . rawurlencode($dest['name'])) }}" class="au-dest-card">
                    <img src="{{ url('/assets/images/aurelia/' . $dest['photo']) }}" alt="{{ $dest['name'] }}" loading="lazy" decoding="async">
                    <div>
                        <span class="au-dest-country">{{ $dest['country'] }}</span>
                        <span class="au-dest-name">{{ $dest['name'] }}</span>
                    </div>
                    <span class="au-dest-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 5. FEATURED COLLECTION (REAL DB DATA) --}}
    <section class="au-section au-section--white">
        <div class="au-shell">
            <div class="au-section-head">
                <div>
                    <p class="au-kicker">Bộ sưu tập NTTH</p>
                    <h2 class="au-heading">Hạng phòng được yêu thích.</h2>
                    <p class="au-sub">Dữ liệu giá và ưu đãi được đồng bộ trực tiếp từ hệ thống phòng nghỉ trên toàn quốc.</p>
                </div>
                <a href="{{ route('rooms.index') }}" class="au-arrow-link">Xem tất cả phòng →</a>
            </div>
            <div class="au-cards-grid">
                @foreach ($featuredRooms as $idx => $room)
                    @php
                        $fallbackPhotos = ['villa.webp', 'chalet.webp', 'riad-room.webp'];
                        $imgPath = !empty($room['ImagePath']) ? url('/' . ltrim($room['ImagePath'], '/')) : url('/assets/images/aurelia/' . $fallbackPhotos[$idx % 3]);
                        $detailUrl = url('/room-detail.html?' . http_build_query([
                            'tier' => $room['RoomTier'],
                            'province' => $room['Province'],
                            'address' => $room['Address'],
                        ]));
                    @endphp
                    <article class="au-card">
                        <a href="{{ $detailUrl }}" class="au-card-media" aria-label="Xem {{ $room['RoomTier'] }} tại {{ $room['Province'] }}">
                            <img src="{{ $imgPath }}" alt="{{ $room['RoomTier'] }} - {{ $room['Province'] }}" loading="lazy" decoding="async">
                            @if ($room['DiscountPercent'] > 0)
                                <span class="au-card-badge">Giảm {{ (int) $room['DiscountPercent'] }}%</span>
                            @else
                                <span class="au-card-badge">Yêu thích</span>
                            @endif
                        </a>
                        <div class="au-card-body">
                            <p class="au-card-place">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                {{ $room['Province'] }}
                            </p>
                            <h3 class="au-card-title">{{ $room['RoomTier'] }}</h3>
                            <span class="au-rating">
                                <span class="au-score">{{ number_format(9.3 + ($idx % 3) * 0.2, 1) }}</span>
                                <span>{{ $room['CompletedStays'] ?: 12 }} lượt lưu trú</span>
                            </span>
                            <p class="au-card-perks">Wi-Fi tốc độ cao · Bữa sáng · Hỗ trợ 24/7</p>
                            <div class="au-card-foot">
                                <p class="au-card-price"><strong>{{ number_format((float) $room['NightPrice'], 0, ',', '.') }} ₫</strong> / đêm</p>
                                <a href="{{ $detailUrl }}" class="au-btn au-btn--outline">Xem phòng →</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. SPLIT OFFER BANNER --}}
    <section id="offers" class="au-shell au-section">
        <div class="au-offer">
            <img src="{{ url('/assets/images/aurelia/chalet.webp') }}" alt="Ưu đãi mùa lễ tại Đà Lạt" loading="lazy" decoding="async">
            <div class="au-offer-body">
                <p class="au-kicker au-kicker--light">Ưu đãi đặc biệt</p>
                <h2>Kỳ nghỉ đồi thông, ưu đãi đến 25%.</h2>
                <p>Đặt trực tiếp tại chi nhánh Đà Lạt và Đà Nẵng để nhận ngay mức giá tốt nhất kèm dịch vụ đưa đón và bữa sáng buffet.</p>
                <a href="{{ url('/rooms.html?province=' . rawurlencode('Đà Lạt')) }}" class="au-btn au-btn--gold">Khám phá ưu đãi →</a>
            </div>
        </div>
    </section>

    {{-- 7. JOURNAL --}}
    <section id="journal" class="au-shell au-section" style="padding-top:0">
        <div class="au-section-head">
            <div>
                <p class="au-kicker">Cẩm nang NTTH</p>
                <h2 class="au-heading">Gợi ý cho chuyến đi đáng nhớ.</h2>
                <p class="au-sub">Những hành trình nhẹ nhàng, quán quen địa phương và trải nghiệm bản sắc tại mỗi vùng đất.</p>
            </div>
        </div>
        <div class="au-journal-grid">
            @foreach ($journal as $post)
                <article class="au-journal-card">
                    <a href="{{ url('/rooms.html?province=' . rawurlencode($post['province'])) }}" class="au-journal-thumb">
                        <img src="{{ url('/assets/images/aurelia/' . $post['photo']) }}" alt="{{ $post['title'] }}" loading="lazy" decoding="async">
                    </a>
                    <p class="au-kicker" style="margin-top:16px">{{ $post['kicker'] }}</p>
                    <h3>{{ $post['title'] }}</h3>
                    <a href="{{ url('/rooms.html?province=' . rawurlencode($post['province'])) }}" class="au-arrow-link">Xem phòng tại {{ $post['province'] }} →</a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- 8. GUESTBOOK / TESTIMONIALS --}}
    <section class="au-section au-section--white au-guestbook">
        <div class="au-shell">
            <p class="au-kicker">Sổ lưu bút</p>
            <div class="au-stars" aria-label="5 trên 5 sao">
                @for ($s = 0; $s < 5; $s++)
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1" aria-hidden="true"><path d="m12 3 2.7 5.7 6.3.9-4.5 4.4 1 6.2-5.5-3-5.5 3 1-6.2L3 9.6l6.3-.9Z"/></svg>
                @endfor
            </div>
            <blockquote class="au-quote" id="auQuote">“{{ $testimonials[0]['quote'] }}”</blockquote>
            <p class="au-quote-meta" id="auQuoteMeta">{{ $testimonials[0]['name'] }} · {{ $testimonials[0]['place'] }}</p>
            <div class="au-dots">
                @foreach ($testimonials as $i => $t)
                    <button type="button" class="au-dot" data-quote="{{ $i }}" aria-label="Xem đánh giá {{ $i + 1 }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"><span></span></button>
                @endforeach
            </div>
            <script type="application/json" id="auTestimonialsData">{!! json_encode($testimonials, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        </div>
    </section>

    {{-- 9. NEWSLETTER --}}
    <section class="au-shell au-section">
        <div class="au-newsletter">
            <div>
                <p class="au-kicker">Bản tin NTTH Stays</p>
                <h2 class="au-heading" style="font-size:clamp(1.8rem,3vw,2.5rem)">Cập nhật ưu đãi sớm nhất.</h2>
                <p class="au-sub">Nhận thông tin hạng phòng mới, kinh nghiệm du lịch và ưu đãi theo mùa.</p>
            </div>
            <form class="au-newsletter-form" id="auNewsletterForm">
                <input type="email" required aria-label="Email nhận bản tin" placeholder="Địa chỉ email của bạn">
                <button type="submit" class="au-btn au-btn--primary">Đăng ký →</button>
                <p id="auNewsletterStatus" role="status" hidden style="width:100%;text-align:right;margin:4px 0 0;font-size:0.88rem;color:var(--forest);font-weight:600;"></p>
            </form>
        </div>
    </section>
</main>
@endsection
