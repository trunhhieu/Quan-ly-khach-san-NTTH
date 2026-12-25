# REGRESSION TEST CHECKLIST — NTTH STAYS

Chạy lại bộ kiểm thử hồi quy sau mỗi lần sửa code hoặc trước khi deploy:

1. **Cú pháp & Dependency:**
   - `php -l` trên toàn bộ file thay đổi.
   - `composer audit --no-interaction` → phải trả `No security vulnerability advisories found.`.
   - `php artisan route:list` → nạp sạch **`66` routes**.
2. **Route công khai & Security Headers:**
   - `/`, `/rooms`, `/room-detail.html?id=16`, `/services`, `/policies`, `/support`, `/login`, `/register`, `/staff/login`, `/admin/login`, `/design-system`, `/api/health` → **`200 OK`**.
   - Đủ 4 header: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
3. **Phân quyền & Bảo mật:**
   - Khách vào `/my-bookings`, `/profile`, `/change-password` → `302 → /login`.
   - Khách vào `/lookup`, `/staff/dashboard.html`, `/admin/dashboard.html` → `302 → /staff/login`.
   - Khách vào `/bookings/1/invoice` → `302 → /?login=1`.
   - `GET /backend/.env` & `/assets/../../backend/.env` → `403`.
   - `POST /admin/api/bookings` không CSRF/Auth → `419`.
4. **Live Chrome DevTools Spot-check:**
   - Trang chủ hiển thị đúng `Nguyễn Minh Anh · Phòng 301` & nhấn `Escape` đóng `#auMobileNav`.
   - Trang `/room-detail.html?id=16` tick dịch vụ tự cộng `#bkSvcSum` / `#bkTotal` với `0` lỗi Console.
   - Staff `/staff/dashboard.html` tải `/staff/api.php` `200 OK` & ảnh trong `#detailDrawer` `200 OK`.
   - Admin `/admin/dashboard.html` chuyển đủ 10 tab & `.admin-entry-toolbar` nằm sát góc phải.
