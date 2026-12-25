# TEST PLAN — NTTH STAYS

> **Phiên bản hệ thống thực tế:** Laravel **`12.78.0`** *(đã cập nhật vá bảo mật từ `12.74.0`)* · PHP **`8.2.12`** · Composer **`2.10.2`** · TiDB Cloud Serverless (`Quanlykhachsan`, TLS) · Design System **Aurelia Stays v2.0**.  
> **Ghi nhận khác biệt tài liệu:** Một số tài liệu cũ và đề bài ghi `Laravel 12.74.0`, nhưng sau khi xử lý `SEC-01` (`SECURITY-FIX-REPORT.md`), phiên bản thực tế xác minh qua `php artisan --version` là **`Laravel Framework 12.78.0`** (`composer audit`: **0 advisories**).

## 1. Mục tiêu
- Đảm bảo cả 3 phân hệ **Client · Staff · Admin** hoạt động chính xác, đồng nhất giao diện, không lỗi JS/HTTP, bảo mật tốt và tuân thủ đúng quy tắc nghiệp vụ đặt phòng đã được chủ dự án xác nhận.

## 2. Phạm vi kiểm thử
- **Trong phạm vi:** Client (`/, /rooms, /room-detail.html, /services, /policies, /support, /login, /register, /my-bookings, /profile, /change-password, /bookings/{id}/invoice, /design-system`), Staff (`/staff/login, /staff/dashboard.html, /staff/api.php`), Admin (`/admin/login, /admin/dashboard.html, /admin/api/*`), bảo mật cơ bản & nghiệp vụ booking/VietQR.
- **Ngoài phạm vi an toàn (tránh sửa dữ liệu thật trên TiDB Cloud dùng chung):** Không thực hiện thanh toán tiền thật, không gửi email/SMS thật, không xoá booking/khách hàng/phòng thật, không load-test song song ghi vào DB cloud.

## 3. Phương pháp & Môi trường
- **Công cụ:** Chrome DevTools MCP (browser subagent, kèm video recording), HTTP/cURL regression scripts, `php -l`, `composer audit`, `php artisan route:list` (`66` routes).
- **URL kiểm thử:** `http://127.0.0.1:8000` (local PHP built-in server qua `backend/dev-router.php`).
- **Quy ước trạng thái:** `Passed` (có bằng chứng thực thi), `Failed` (đang lỗi), `Blocked` (bị chặn bởi môi trường/chính sách/dữ liệu), `Not Run` (chưa thực thi để bảo vệ dữ liệu thật).

## 4. Tiêu chí hoàn thành
- Không còn lỗi `Critical` / `High` đang mở trong mã nguồn ứng dụng.
- Tỷ lệ **Pass rate** được tính trên số Test Case **đã thực thi đủ điều kiện** (`Passed / (Passed + Failed)`), **không** tính `Blocked` hoặc `Not Run` vào mẫu số.
