@extends('layouts.client')

@section('title', 'Đổi mật khẩu | NTTH Stays')

@section('content')
<main class="au-shell au-section">
    <div style="margin-bottom:28px">
        <p class="au-kicker">Bảo mật tài khoản</p>
        <h1 class="au-heading">Đổi mật khẩu.</h1>
        <p class="au-sub">Sử dụng mật khẩu mạnh tối thiểu 6 ký tự để bảo vệ tài khoản đặt phòng của bạn.</p>
    </div>

    <div class="au-search-layout" style="margin-top:0">
        <nav class="au-filter-panel" aria-label="Menu tài khoản" style="display:grid;gap:8px">
            <a href="{{ route('bookings.index') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Lịch sử đặt phòng</a>
            <a href="{{ route('bookings.lookup') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Tra cứu đơn</a>
            <a href="{{ route('profile.show') }}" class="au-btn au-btn--outline" style="justify-content:flex-start">Hồ sơ cá nhân</a>
            <a href="{{ route('profile.password') }}" class="au-btn au-btn--primary" style="justify-content:flex-start">Đổi mật khẩu</a>
        </nav>

        <section class="au-panel" style="margin:0">
            @if (session('status'))
                <div class="au-auth-msg au-auth-msg--success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="au-auth-msg au-auth-msg--error" role="alert" style="margin-bottom:16px">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('profile.password.update') }}" class="au-auth-form" style="margin-top:0">
                @csrf
                <label>
                    Mật khẩu hiện tại
                    <input type="password" name="current_password" class="au-field" autocomplete="current-password" required>
                </label>
                <label>
                    Mật khẩu mới
                    <input type="password" name="new_password" class="au-field" minlength="6" autocomplete="new-password" required>
                </label>
                <label>
                    Xác nhận mật khẩu mới
                    <input type="password" name="new_password_confirmation" class="au-field" minlength="6" autocomplete="new-password" required>
                </label>
                <button type="submit" class="au-btn au-btn--primary" style="justify-self:start">Cập nhật mật khẩu</button>
            </form>
        </section>
    </div>
</main>
@endsection
