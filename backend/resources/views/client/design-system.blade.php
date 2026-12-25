@extends('layouts.client')

@section('title', 'Design System & UI Kit | NTTH Stays')

@section('content')
<main class="au-shell au-section" style="display:grid;gap:36px">
    <div>
        <p class="au-kicker">Aurelia Stays v2.0</p>
        <h1 class="au-heading">NTTH Stays Design System.</h1>
        <p class="au-sub">Hệ thống Design Tokens và Blade UI Components dùng chung cho toàn bộ website khách hàng, cổng nhân viên và trang quản trị.</p>
    </div>

    {{-- 1. COLOR PALETTE --}}
    <x-ui.card padding="lg">
        <h2 style="margin:0 0 18px;font-family:var(--ds-font-display);color:var(--ds-primary)">1. Bảng màu (Color Tokens)</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px">
            @foreach ([
                ['--ds-primary', '#173f35', 'Forest Primary'],
                ['--ds-primary-hover', '#255649', 'Forest Hover'],
                ['--ds-accent', '#c5a46d', 'Champagne Gold'],
                ['--ds-accent-ink', '#78592e', 'Gold Ink'],
                ['--ds-bg', '#f8f6f1', 'Ivory Canvas'],
                ['--ds-bg-warm', '#f2eee5', 'Warm Ivory'],
                ['--ds-text', '#222924', 'Primary Ink'],
                ['--ds-text-secondary', '#555e56', 'Muted Ink'],
                ['--ds-border', '#e3dfd5', 'Border Line'],
                ['--ds-success', '#1e6b52', 'Success'],
                ['--ds-warning', '#8c6223', 'Warning'],
                ['--ds-error', '#9e3d35', 'Error / Danger'],
                ['--ds-info', '#28577a', 'Info'],
            ] as [$token, $hex, $name])
                <div style="border:1px solid var(--ds-border);border-radius:var(--radius-lg);overflow:hidden;background:var(--ds-surface)">
                    <div style="height:56px;background:var({{ $token }})"></div>
                    <div style="padding:10px 12px;font-size:0.8rem">
                        <strong style="display:block;color:var(--ds-text)">{{ $name }}</strong>
                        <code style="color:var(--ds-text-muted);font-size:0.74rem">{{ $hex }} · {{ $token }}</code>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    {{-- 2. TYPOGRAPHY --}}
    <x-ui.card padding="lg">
        <h2 style="margin:0 0 18px;font-family:var(--ds-font-display);color:var(--ds-primary)">2. Typography Scale</h2>
        <div style="display:grid;gap:14px">
            <div style="font-family:var(--ds-font-display);font-size:var(--ds-text-h1);color:var(--ds-primary);line-height:1.15">H1 — Playfair Display · Kỳ nghỉ tinh tuyển</div>
            <div style="font-family:var(--ds-font-display);font-size:var(--ds-text-h2);color:var(--ds-primary);line-height:1.25">H2 — Không gian nghỉ dưỡng đẳng cấp</div>
            <div style="font-family:var(--ds-font-display);font-size:var(--ds-text-h3);color:var(--ds-primary)">H3 — Chi tiết hạng phòng &amp; dịch vụ</div>
            <p style="margin:0;font-size:var(--ds-text-body-lg);color:var(--ds-text)">Body Large (Be Vietnam Pro) — Dễ đọc tối ưu cho nội dung giới thiệu và mô tả khách sạn.</p>
            <p style="margin:0;font-size:var(--ds-text-body);color:var(--ds-text-secondary)">Body Default (15px) — Văn bản chính xuyên suốt hệ thống Client, Staff và Admin.</p>
            <p style="margin:0;font-size:var(--ds-text-caption);color:var(--ds-text-muted);text-transform:uppercase;letter-spacing:0.16em;font-weight:700">Kicker / Caption — NTTH STAYS DESIGN TOKENS</p>
        </div>
    </x-ui.card>

    {{-- 3. BUTTONS --}}
    <x-ui.card padding="lg">
        <h2 style="margin:0 0 18px;font-family:var(--ds-font-display);color:var(--ds-primary)">3. Buttons (&lt;x-ui.button&gt;)</h2>
        <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:16px">
            <x-ui.button variant="primary">Primary</x-ui.button>
            <x-ui.button variant="secondary">Secondary</x-ui.button>
            <x-ui.button variant="outline">Outline</x-ui.button>
            <x-ui.button variant="ghost">Ghost</x-ui.button>
            <x-ui.button variant="danger">Danger</x-ui.button>
            <x-ui.button variant="link" :href="route('rooms.index')">Link Button →</x-ui.button>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center">
            <x-ui.button variant="primary" size="sm">Small</x-ui.button>
            <x-ui.button variant="primary" size="md">Medium</x-ui.button>
            <x-ui.button variant="primary" size="lg">Large</x-ui.button>
            <x-ui.button variant="primary" :loading="true">Đang xử lý</x-ui.button>
            <x-ui.button variant="outline" :disabled="true">Disabled</x-ui.button>
        </div>
    </x-ui.card>

    {{-- 4. FORM INPUTS --}}
    <x-ui.card padding="lg">
        <h2 style="margin:0 0 18px;font-family:var(--ds-font-display);color:var(--ds-primary)">4. Form Inputs (&lt;x-ui.input&gt;)</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px">
            <x-ui.input name="demo_name" label="Họ và tên" placeholder="Nguyễn Minh Anh" helper="Hiển thị trên hoá đơn đặt phòng." :required="true" />
            <x-ui.input name="demo_email" type="email" label="Email liên hệ" placeholder="khach@example.com" error="Vui lòng nhập địa chỉ email hợp lệ." />
            <x-ui.input name="demo_disabled" label="Trường chỉ đọc" value="NTTH-10024" :disabled="true" />
        </div>
    </x-ui.card>

    {{-- 5. BADGES, STATUS & PRICE DISPLAY --}}
    <x-ui.card padding="lg">
        <h2 style="margin:0 0 18px;font-family:var(--ds-font-display);color:var(--ds-primary)">5. Badges, Booking Status &amp; Price Display</h2>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px">
            <x-ui.booking-status status="Pending" />
            <x-ui.booking-status status="Confirmed" />
            <x-ui.booking-status status="InHouse" />
            <x-ui.booking-status status="Completed" />
            <x-ui.booking-status status="Cancelled" />
            <x-ui.booking-status status="Paid" />
            <x-ui.booking-status status="Maintenance" />
            <x-ui.badge variant="gold">Ưu đãi 15%</x-ui.badge>
        </div>
        <x-ui.price-display :price="1701000" :original-price="1890000" :discount="10" />
    </x-ui.card>

    {{-- 6. ALERTS, SKELETON & EMPTY STATE --}}
    <div style="display:grid;gap:14px">
        <x-ui.alert variant="success" title="Đặt phòng thành công">Đơn của bạn đã được lưu và gửi xác nhận qua email.</x-ui.alert>
        <x-ui.alert variant="warning" title="Lưu ý giữ phòng">Đơn chưa thanh toán sẽ tự động hết hạn sau thời gian quy định.</x-ui.alert>
        <x-ui.alert variant="error" title="Không thể thực hiện">Phòng đã kín lịch trong khoảng ngày bạn chọn.</x-ui.alert>
        <x-ui.alert variant="info" title="Thanh toán VietQR">Quét mã QR để đối soát tự động tại quầy lễ tân.</x-ui.alert>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px">
        <x-ui.card hoverable="true">
            <h3 style="margin:0 0 10px;font-family:var(--ds-font-display);color:var(--ds-primary)">Skeleton Loading</h3>
            <div style="display:grid;gap:10px">
                <div class="ds-skeleton" style="height:18px;width:65%"></div>
                <div class="ds-skeleton" style="height:14px;width:100%"></div>
                <div class="ds-skeleton" style="height:14px;width:82%"></div>
            </div>
        </x-ui.card>

        <x-ui.empty-state
            title="Chưa có phòng phù hợp"
            description="Thử thay đổi bộ lọc ngày nhận phòng hoặc khoảng giá để xem thêm lựa chọn."
            action-label="Xem tất cả phòng"
            :action-url="route('rooms.index')"
        />
    </div>
</main>
@endsection
