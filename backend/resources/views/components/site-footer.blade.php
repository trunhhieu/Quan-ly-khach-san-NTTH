<footer class="au-footer">
    <div class="au-shell">
        <div class="au-footer-top">
            <a href="{{ route('home') }}" class="au-footer-brand">
                <svg viewBox="0 0 44 44" width="34" height="34" fill="none" aria-hidden="true">
                    <path d="M22 2 42 22 22 42 2 22 22 2Z" stroke="currentColor" stroke-width="1.35"/>
                    <path d="m11 30 11-17 11 17m-17-6h12m-6-16v6m-3-3h6M9 31h7m12 0h7" stroke="currentColor" stroke-width="1.25"/>
                </svg>
                <span>NTTH STAYS</span>
            </a>

            <nav class="au-footer-nav" aria-label="Liên kết chân trang">
                <a href="{{ route('home') }}#destinations">Điểm đến</a>
                <a href="{{ route('rooms.index') }}">Đặt phòng</a>
                <a href="{{ route('services') }}">Dịch vụ</a>
                @if (session()->has('user_id') || session()->has('employee_id'))
                    <a href="{{ route('bookings.lookup') }}">Tra cứu đơn</a>
                @endif
                <a href="{{ route('policies') }}">Chính sách</a>
                <a href="{{ route('support') }}">Hỗ trợ</a>
            </nav>
        </div>
        <p class="au-footer-copy">© {{ date('Y') }} NTTH Stays · Hệ thống khách sạn &amp; nghỉ dưỡng cao cấp tại Việt Nam.</p>
    </div>
</footer>
