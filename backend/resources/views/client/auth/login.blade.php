@extends('layouts.client')

@section('title', 'Đăng nhập | NTTH Stays')

@section('content')
<main class="au-shell au-auth-wrap">
    <div class="au-auth-card">
        <div class="au-auth-media">
            <img src="{{ url('/assets/images/aurelia/como.webp') }}" alt="Không gian nghỉ dưỡng NTTH Stays">
            <svg viewBox="0 0 44 44" width="44" height="44" fill="none" style="color:var(--gold)" aria-hidden="true">
                <path d="M22 2 42 22 22 42 2 22 22 2Z" stroke="currentColor" stroke-width="1.35"/>
                <path d="m11 30 11-17 11 17m-17-6h12m-6-16v6m-3-3h6M9 31h7m12 0h7" stroke="currentColor" stroke-width="1.25"/>
            </svg>
            <p>Những nơi chốn tuyệt vời luôn ở lại cùng bạn.</p>
        </div>

        <div class="au-auth-body">
            <p class="au-kicker">Sổ lưu bút NTTH</p>
            <h1 class="au-heading" style="font-size:clamp(2rem,3vw,2.6rem)">Chào mừng trở lại.</h1>
            <p class="au-sub" style="margin-top:8px">Đăng nhập bằng tài khoản khách hàng, nhân viên hoặc quản trị viên.</p>

            @if (session('status'))
                <div class="au-auth-msg au-auth-msg--success" role="status" style="margin-top:16px">{{ session('status') }}</div>
            @endif

            <form class="au-auth-form" id="auLoginForm">
                <label>
                    Tên đăng nhập
                    <input type="text" id="auLoginUsername" name="username" class="au-field" placeholder="VD: khachhang, staff_hn, admin" autocomplete="username" required>
                </label>
                <label>
                    Mật khẩu
                    <input type="password" id="auLoginPassword" name="password" class="au-field" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                </label>
                <div id="auLoginMessage" class="au-auth-msg" role="status" hidden></div>
                <button type="submit" id="auLoginSubmit" class="au-btn au-btn--primary" style="width:100%;min-height:48px">Đăng nhập →</button>
            </form>

            <div class="au-auth-foot">
                Chưa có tài khoản? <a href="{{ route('register') }}" style="color:var(--forest);font-weight:700">Tạo tài khoản mới</a>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('auLoginForm');
    const msg = document.getElementById('auLoginMessage');
    const btn = document.getElementById('auLoginSubmit');
    if (!form || !msg || !btn) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        msg.hidden = true;
        msg.className = 'au-auth-msg';
        btn.disabled = true;
        const oldText = btn.textContent;
        btn.textContent = 'Đang đăng nhập…';

        try {
            const response = await fetch(@json(url('/api/auth/login')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    username: document.getElementById('auLoginUsername').value.trim(),
                    password: document.getElementById('auLoginPassword').value,
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Đăng nhập chưa thành công.');
            }
            msg.hidden = false;
            msg.classList.add('au-auth-msg--success');
            msg.textContent = 'Đăng nhập thành công! Đang chuyển trang…';
            const dest = result.redirect ? (@json(url('/')) + '/' + String(result.redirect).replace(/^\/+/, '')) : @json(route('home'));
            setTimeout(() => { window.location.href = dest; }, 350);
        } catch (err) {
            msg.hidden = false;
            msg.classList.add('au-auth-msg--error');
            msg.textContent = err.message || 'Không thể kết nối máy chủ.';
            btn.disabled = false;
            btn.textContent = oldText;
        }
    });
})();
</script>
@endpush
