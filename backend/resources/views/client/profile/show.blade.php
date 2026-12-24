@extends('layouts.client')

@section('title', 'Hồ sơ cá nhân | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:28px">
        <p class="au-kicker">Tài khoản NTTH</p>
        <h1 class="au-heading">Hồ sơ cá nhân.</h1>
        <p class="au-sub">Cập nhật tên hiển thị và số điện thoại liên hệ cho các đơn đặt phòng tiếp theo.</p>
    </div>

    <div class="au-search-layout" style="margin-top:0">
        <nav class="au-filter-panel" aria-label="Menu tài khoản" style="display:grid;gap:8px">
            <a href="{{ route('bookings.index') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Lịch sử đặt phòng</a>
            <a href="{{ route('bookings.lookup') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Tra cứu đơn</a>
            <a href="{{ route('profile.show') }}" class="au-btn au-btn--primary" style="justify-content:flex-start">Hồ sơ cá nhân</a>
            <a href="{{ route('profile.password') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Đổi mật khẩu</a>
        </nav>

        <section class="au-panel" style="margin:0">
            @if (session('status'))
                <div class="au-auth-msg au-auth-msg--success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="au-auth-msg au-auth-msg--error" role="alert" style="margin-bottom:16px">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('profile.update') }}" class="au-auth-form" style="margin-top:0">
                @csrf
                <label>
                    Tên đăng nhập
                    <input type="text" class="au-field" value="{{ $user->Username }}" disabled style="background:var(--ivory);color:var(--muted)">
                </label>
                <label>
                    Email {{ $user->EmailVerified ? '(Đã xác minh)' : '(Chưa xác minh)' }}
                    <input type="email" class="au-field" value="{{ $user->Email }}" disabled style="background:var(--ivory);color:var(--muted)">
                </label>
                <label>
                    Họ và tên hiển thị
                    <input type="text" name="display_name" class="au-field" value="{{ old('display_name', $user->DisplayName ?: $user->Username) }}" required>
                </label>
                <label>
                    Số điện thoại
                    <input type="tel" name="phone" class="au-field" value="{{ old('phone', $user->Phone) }}" placeholder="0912345678">
                </label>
                <button type="submit" class="au-btn au-btn--primary" style="justify-self:start">Lưu thay đổi</button>
            </form>
        </section>
    </div>
</main>
@endsection
