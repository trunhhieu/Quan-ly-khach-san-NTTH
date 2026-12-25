# Bảo mật hệ thống — NTTH Stays

## 1. Xác thực & Phân quyền (Authentication & Authorization)
- **Tách cổng đăng nhập:** Khách hàng đăng nhập tại `/login`; Nhân viên & Admin đăng nhập tại `/staff/login` (hoặc `/admin/login`).
- **Middleware phân quyền:**
  - `staff` (`EnsureUserIsStaff`): yêu cầu `employee_id` đang `Active`.
  - `admin` (`EnsureUserIsAdmin`): yêu cầu `employee_id` đang `Active` với `Position = 'Admin'`.
- **Chống IDOR:**
  - `BookingPolicy` (`app/Policies/BookingPolicy.php`) chuẩn hoá kiểm tra chủ sở hữu (`UserId`), nhân viên cùng chi nhánh (`WorkAddress === room.Address`) và Admin.
  - `/lookup` chỉ dành cho nhân viên/admin; khách hàng nhận `403`, khách vãng lai chuyển hướng `302 → /staff/login`.

## 2. Chống Brute-force & Security Headers
- **Rate Limiting (`throttle`):**
  - `POST /staff/login` — `10 req/phút`
  - `GET /lookup`, `/lookup.html` — `30 req/phút`
  - `POST /api/auth/login`, `register`, `verify-otp` — `10 req/phút`
  - `POST /api/auth/resend-otp` — `5 req/phút`
- **HTTP Security Headers** (`app/Http/Middleware/SecurityHeaders.php`):
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: geolocation=(), microphone=(), camera=()`

## 3. Toàn vẹn nghiệp vụ đặt phòng & Upload
- **Chống Race Condition:** Cả `RoomDetailController::book()` và `AdminDataController::storeBooking()` đều dùng **`DB::transaction()` + `lockForUpdate()`** trên bản ghi `rooms`, kết hợp `RoomAvailabilityService` (tự động giữ phòng `Pending` trong 1 giờ).
- **Tính giá ở Backend:** Không tin tưởng giá tiền hay tổng tiền gửi từ Frontend.
- **Cấu hình VietQR:** Tách ra `config/vietqr.php` + `VietQrService` (không gọi `env()` trực tiếp trong Controller).
- **Upload Banner:** Giới hạn `jpg,jpeg,png,webp`, tối đa `8 MB`, tự dọn file rác nếu ghi DB thất bại.
- **Exception Handling:** Các route `api/*` và `admin/api/*` trả JSON nhất quán, ẩn stack trace khi `APP_DEBUG=false`.

## 4. Checklist Production
- Đặt `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dùng HTTPS.
- Không commit `backend/.env` hoặc mật khẩu DB / API key.
- Chạy `php artisan config:cache` và `php artisan route:cache` sau khi deploy.
