<header class="main-header" id="page-top" tabindex="-1">

    <div class="header-container">

        <!-- Logo -->
        <a
            href="{{ route('home') }}"
            class="logo"
        >
            NTTH
        </a>


        <!-- Navigation -->
        <nav class="main-nav">

            <a
                href="{{ route('rooms.index') }}"
            >
                Đặt phòng
            </a>


            <a
                href="{{ route('services') }}"
            >
                Dịch vụ
            </a>


            <a
                href="{{ route('policies') }}"
            >
                Chính sách
            </a>


            <a
                href="{{ route('support') }}"
            >
                Hỗ trợ
            </a>

        </nav>


        <!-- Account -->
        <div class="account-area">
            @if (session()->has('user_id'))
                <div class="user-menu">
                    <button class="user-button" id="userButton" type="button">
                        <img src="{{ asset('client/images/userimange/avata.jpg') }}" alt="" class="avatar">
                        <span class="user-display-name" title="{{ session('username') }}">{{ session('username', 'Khách hàng') }}</span>
                        <span class="arrow">▼</span>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="{{ route('profile.show') }}">Hồ sơ cá nhân</a>
                        <a href="{{ route('bookings.index') }}">Lịch sử đặt phòng</a>
                        <a href="{{ route('profile.password') }}">Mật khẩu</a>
                        <div class="dropdown-line"></div>
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button type="submit" class="logout-link">Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @else
                <img src="{{ asset('client/images/userimange/avata.jpg') }}" alt="" class="avatar">
                <div class="auth-links">
                    <a href="#" id="openLoginModal">Đăng nhập</a>
                    <span>/</span>
                    <a href="#" id="openRegisterModal">Đăng ký</a>
                </div>
            @endif

        </div>

    </div>

</header>
