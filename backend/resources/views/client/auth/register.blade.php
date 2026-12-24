@extends('layouts.client')

@section('title', 'Đăng ký tài khoản | NTTH Stays')

@section('content')
<main class="au-shell au-auth-wrap">
    <div class="au-auth-card">
        <div class="au-auth-media">
            <img src="{{ url('/assets/images/aurelia/villa.webp') }}" alt="Biệt thự nghỉ dưỡng NTTH Stays">
            <svg viewBox="0 0 44 44" width="44" height="44" fill="none" style="color:var(--gold)" aria-hidden="true">
                <path d="M22 2 42 22 22 42 2 22 22 2Z" stroke="currentColor" stroke-width="1.35"/>
                <path d="m11 30 11-17 11 17m-17-6h12m-6-16v6m-3-3h6M9 31h7m12 0h7" stroke="currentColor" stroke-width="1.25"/>
            </svg>
            <p>Bắt đầu những chuyến đi trọn vẹn cùng NTTH Stays.</p>
        </div>

        <div class="au-auth-body">
            <p class="au-kicker">Thành viên mới</p>
            <h1 class="au-heading" style="font-size:clamp(2rem,3vw,2.6rem)">Tạo tài khoản.</h1>
            <p class="au-sub" style="margin-top:8px">Quản lý lịch sử đặt phòng, hoá đơn điện tử và ưu đãi nhanh chóng.</p>

            <form class="au-auth-form" id="auRegisterForm">
                <label>
                    Tên đăng nhập
                    <input type="text" id="auRegUsername" class="au-field" placeholder="VD: minhanh2026" required>
                </label>
                <label>
                    Email
                    <input type="email" id="auRegEmail" class="au-field" placeholder="ban@email.com" required>
                </label>
                <label>
                    Số điện thoại
                    <input type="tel" id="auRegPhone" class="au-field" placeholder="0912345678" required>
                </label>
                <label>
                    Mật khẩu
                    <input type="password" id="auRegPassword" class="au-field" minlength="6" placeholder="Tối thiểu 6 ký tự" required>
                </label>
                <div id="auRegMessage" class="au-auth-msg" role="status" hidden></div>
                <button type="submit" id="auRegSubmit" class="au-btn au-btn--primary" style="width:100%;min-height:48px">Đăng ký →</button>
            </form>

            <div class="au-auth-foot">
                Đã có tài khoản? <a href="{{ route('login') }}" style="color:var(--forest);font-weight:700">Quay lại đăng nhập</a>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('auRegisterForm');
    const msg = document.getElementById('auRegMessage');
    const btn = document.getElementById('auRegSubmit');
    if (!form || !msg || !btn) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        msg.hidden = true;
        msg.className = 'au-auth-msg';
        btn.disabled = true;
        const oldText = btn.textContent;
        btn.textContent = 'Đang xử lý…';

        try {
            const response = await fetch(@json(url('/api/auth/register')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    username: document.getElementById('auRegUsername').value.trim(),
                    email: document.getElementById('auRegEmail').value.trim(),
                    phone: document.getElementById('auRegPhone').value.trim(),
                    password: document.getElementById('auRegPassword').value,
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Đăng ký chưa thành công.');
            }
            msg.hidden = false;
            msg.classList.add('au-auth-msg--success');
            msg.textContent = result.message || 'Đăng ký thành công! Vui lòng kiểm tra email xác minh OTP.';
        } catch (err) {
            msg.hidden = false;
            msg.classList.add('au-auth-msg--error');
            msg.textContent = err.message || 'Không thể kết nối máy chủ.';
        } finally {
            btn.disabled = false;
            btn.textContent = oldText;
        }
    });
})();
</script>
@endpush
