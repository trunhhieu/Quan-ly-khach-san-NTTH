<header class="au-header" id="page-top" tabindex="-1">
    <div class="au-shell au-header-inner">
        <a href="{{ route('home') }}" class="au-brand" aria-label="NTTH Stays Trang chủ">
            <span class="au-brand-crest">
                <svg viewBox="0 0 44 44" width="38" height="38" fill="none" aria-hidden="true">
                    <path d="M22 2 42 22 22 42 2 22 22 2Z" stroke="currentColor" stroke-width="1.35"/>
                    <path d="m11 30 11-17 11 17m-17-6h12m-6-16v6m-3-3h6M9 31h7m12 0h7" stroke="currentColor" stroke-width="1.25"/>
                </svg>
            </span>
            <span>
                <span class="au-brand-name">NTTH</span>
                <span class="au-brand-sub">STAYS</span>
            </span>
        </a>

        <nav class="au-nav" aria-label="Điều hướng chính">
            <a href="{{ route('home') }}#destinations">Điểm đến</a>
            <a href="{{ route('rooms.index') }}" class="{{ request()->routeIs('rooms.*', 'pages.rooms') ? 'is-active' : '' }}">Đặt phòng</a>
            <a href="{{ route('home') }}#offers">Ưu đãi</a>
            <a href="{{ route('services') }}" class="{{ request()->routeIs('services', 'pages.services') ? 'is-active' : '' }}">Dịch vụ</a>
            @if (session()->has('employee_id'))
                <a href="{{ route('bookings.lookup') }}" class="{{ request()->routeIs('bookings.lookup*') ? 'is-active' : '' }}">Tra cứu đơn</a>
            @endif
        </nav>

        <div class="au-header-actions">
            <a href="{{ route('bookings.index') }}" class="au-icon-btn" aria-label="Lịch sử đặt phòng" title="Lịch sử đặt phòng">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4m8-4v4M3 10h18"/><path d="m9 15 2 2 4-4"/></svg>
            </a>

            @if (session()->has('user_id') || session()->has('employee_id'))
                <div class="au-user-menu">
                    <button type="button" class="au-btn au-btn--outline" id="auUserBtn" aria-expanded="false">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
                        <span>{{ session('username') ?: session('employee_username') ?: 'Tài khoản' }}</span>
                    </button>
                    <div class="au-user-dropdown" id="auUserDropdown" hidden>
                        @if (session()->has('employee_id'))
                            @if (!empty($headerIsAdmin))
                                <a href="{{ route('admin.dashboard') }}">Quản trị hệ thống</a>
                            @endif
                            <a href="{{ route('staff.dashboard') }}">Không gian nhân viên</a>
                        @else
                            <a href="{{ route('profile.show') }}">Hồ sơ cá nhân</a>
                            <a href="{{ route('bookings.index') }}">Lịch sử đặt phòng</a>
                            <a href="{{ route('profile.password') }}">Đổi mật khẩu</a>
                        @endif
                        <div class="au-divider"></div>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="au-logout">Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="au-btn au-btn--outline">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
                    <span>Đăng nhập</span>
                </a>
            @endif

            <button type="button" class="au-icon-btn au-mobile-toggle" id="auMenuToggle" aria-label="Mở menu" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    <nav class="au-shell au-mobile-nav" id="auMobileNav" aria-label="Menu di động" hidden>
        <a href="{{ route('home') }}">Trang chủ</a>
        <a href="{{ route('home') }}#destinations">Điểm đến</a>
        <a href="{{ route('rooms.index') }}">Đặt phòng</a>
        <a href="{{ route('home') }}#offers">Ưu đãi</a>
        <a href="{{ route('services') }}">Dịch vụ</a>
        @if (session()->has('employee_id'))
            <a href="{{ route('bookings.lookup') }}">Tra cứu đơn</a>
        @endif
        <a href="{{ route('policies') }}">Chính sách</a>
        <a href="{{ route('support') }}">Hỗ trợ</a>
    </nav>
</header>
