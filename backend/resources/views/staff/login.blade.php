<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cổng đăng nhập nội bộ | NTTH Stays</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('/assets/css/design-tokens.css') }}?v=1">
    <link rel="stylesheet" href="{{ url('/assets/css/aurelia.css') }}?v=9">
</head>
<body style="background:#102923;min-height:100vh;display:grid;place-items:center;padding:24px 16px">
    <main class="au-auth-card" style="width:100%;max-width:940px;box-shadow:0 28px 64px rgba(0,0,0,0.42)">
        <div class="au-auth-media" style="background:#173f35">
            <img src="{{ url('/assets/images/aurelia/chalet.webp') }}" alt="NTTH Stays Internal Portal">
            <svg viewBox="0 0 44 44" width="44" height="44" fill="none" style="color:var(--gold)" aria-hidden="true">
                <path d="M22 2 42 22 22 42 2 22 22 2Z" stroke="currentColor" stroke-width="1.35"/>
                <path d="m11 30 11-17 11 17m-17-6h12m-6-16v6m-3-3h6M9 31h7m12 0h7" stroke="currentColor" stroke-width="1.25"/>
            </svg>
            <p>Cổng vận hành &amp; quản trị NTTH Stays.</p>
            <small style="color:rgba(255,255,255,0.82);margin-top:8px;font-size:0.86rem">Hệ thống tự động điều hướng đến không gian Nhân viên hoặc Quản trị viên theo quyền tài khoản.</small>
        </div>

        <div class="au-auth-body">
            <p class="au-kicker">Nội bộ · Staff &amp; Admin</p>
            <h1 class="au-heading" style="font-size:clamp(1.8rem,2.8vw,2.35rem)">Đăng nhập hệ thống.</h1>
            <p class="au-sub" style="margin-top:8px">Chỉ dành cho tài khoản nhân viên lễ tân và quản trị viên đang hoạt động.</p>

            <form class="au-auth-form" id="staffLoginForm">
                <label>
                    Tên đăng nhập nội bộ
                    <input type="text" id="staffUsername" class="au-field" placeholder="VD: staff_hn hoặc admin" autocomplete="username" required>
                </label>
                <label>
                    Mật khẩu
                    <input type="password" id="staffPassword" class="au-field" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                </label>
                <div id="staffLoginMessage" class="au-auth-msg" role="status" hidden></div>
                <button type="submit" id="staffLoginSubmit" class="au-btn au-btn--primary" style="width:100%;min-height:48px">Đăng nhập vào hệ thống →</button>
            </form>

            <div class="au-auth-foot" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
                <a href="{{ route('home') }}" style="color:var(--forest);font-weight:600;text-decoration:none">← Về trang khách hàng</a>
                <a href="{{ route('login') }}" style="color:var(--muted);text-decoration:none">Cổng khách hàng</a>
            </div>
        </div>
    </main>

    <script>
    (() => {
        const form = document.getElementById('staffLoginForm');
        const msg = document.getElementById('staffLoginMessage');
        const btn = document.getElementById('staffLoginSubmit');
        if (!form || !msg || !btn) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            msg.hidden = true;
            msg.className = 'au-auth-msg';
            btn.disabled = true;
            const oldText = btn.textContent;
            btn.textContent = 'Đang xác thực…';

            try {
                const res = await fetch(@json(route('staff.login.submit')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        username: document.getElementById('staffUsername').value.trim(),
                        password: document.getElementById('staffPassword').value,
                    }),
                });
                const result = await res.json();
                if (!res.ok || !result.success) {
                    throw new Error(result.message || 'Đăng nhập không thành công.');
                }
                msg.hidden = false;
                msg.classList.add('au-auth-msg--success');
                msg.textContent = result.message || 'Đăng nhập thành công!';
                setTimeout(() => { window.location.href = result.redirect; }, 280);
            } catch (err) {
                msg.hidden = false;
                msg.classList.add('au-auth-msg--error');
                msg.textContent = err.message || 'Chưa thể kết nối máy chủ.';
                btn.disabled = false;
                btn.textContent = oldText;
            }
        });
    })();
    </script>
</body>
</html>
