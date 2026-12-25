# Danh mục API — NTTH Stays

## 1. Public API (`routes/api.php`)

| Method | Endpoint | Rate Limit | Mô tả |
| --- | --- | :---: | --- |
| `GET` | `/api/health` | — | Kiểm tra trạng thái server (`{"success":true,"status":"ok"}`) |
| `GET` | `/api/home` | — | Dữ liệu trang chủ (cache 60s) |
| `GET` | `/api/rooms` | — | Danh sách phòng kèm bộ lọc |
| `POST` | `/api/auth/login` | `10/min` | Đăng nhập khách hàng |
| `POST` | `/api/auth/register` | `10/min` | Đăng ký tài khoản & gửi OTP |
| `POST` | `/api/auth/verify-otp` | `10/min` | Xác thực OTP |
| `POST` | `/api/auth/resend-otp` | `5/min` | Gửi lại mã OTP |

## 2. Admin API (`routes/admin.php` — middleware `admin`)

| Method | Endpoint | Mô tả |
| --- | --- | --- |
| `GET` | `/admin/api/overview` | Số liệu KPI, biểu đồ 7 ngày, trạng thái phòng, đơn gần đây |
| `GET` | `/admin/api/modules` | Dữ liệu quản trị (`bookings`, `rooms`, `customers`, `employees`, `services`, `pricing`, `reviews`) |
| `GET` | `/admin/api/reports` | Báo cáo doanh thu theo khoảng ngày (`from`, `to`) |
| `POST` | `/admin/api/bookings` | Tạo đặt phòng (`StoreBookingRequest` + `DB::transaction` + `lockForUpdate`) |
| `POST` | `/admin/api/rooms` | Thêm phòng mới |
| `POST` | `/admin/api/customers` | Thêm khách hàng |
| `POST` | `/admin/api/employees` | Thêm nhân viên |
| `POST` | `/admin/api/services` | Thêm dịch vụ |
| `PATCH` | `/admin/api/pricing/{pricing}` | Cập nhật giá phòng & ưu đãi |
| `GET/POST/PATCH/DELETE` | `/admin/api/banners(/{banner})` | Quản lý banner CMS |

## 3. Staff API (`backend/legacy/staff/api.php`)

- `GET /staff/api.php`: Trả dữ liệu phòng, đơn đặt, dịch vụ, đánh giá theo cơ sở nhân viên.
- `POST /staff/api.php`: Thực hiện check-in, check-out, xác nhận đơn, thanh toán (yêu cầu `csrf_token`).

## 4. Format lỗi JSON chuẩn hoá
```json
{
  "success": false,
  "message": "Mô tả lỗi thân thiện",
  "errors": { "field": ["Chi tiết validation (nếu 422)"] }
}
```
