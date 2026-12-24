# NTTH Hotel

Hệ thống quản lý khách sạn & đặt phòng trực tuyến (Laravel 12 + PHP + MySQL/TiDB Cloud), tách rõ `frontend/` và `backend/`.

Xem chi tiết kiến trúc thư mục và luồng xử lý tại [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Cấu trúc chính

- `frontend/`: giao diện khách hàng (`client/`), nhân viên (`staff/`), quản trị (`admin/`) và tài nguyên dùng chung (`assets/`).
- `backend/`: Laravel 12 root (`app/`, `config/`, `database/`, `routes/`, `storage/`, `tests/`, `legacy/`).
- `backend/database/sql/`: `schema.sql` (schema đầy đủ + dữ liệu mẫu) và `patches/` (6 bản vá SQL lịch sử).
- `backend/dev-router.php`: router phục vụ đầy đủ static assets + Laravel khi chạy bằng PHP built-in server.
- `.htaccess`: cấu hình rewrite & chặn truy cập trực tiếp `backend/` khi chạy trên XAMPP Apache.

## Cài đặt & chạy nhanh (Local)

```powershell
# 1. Cài dependencies
cd backend
composer install

# 2. Tạo file môi trường & sinh APP_KEY
Copy-Item .env.example .env
php artisan key:generate
# -> Cấu hình DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD trong backend/.env
# -> Import backend/database/sql/schema.sql vào MySQL/TiDB Cloud

# 3. Chạy server (từ thư mục gốc dự án)
cd ..
php -S 127.0.0.1:8000 -t . backend/dev-router.php
```

Mở trình duyệt tại `http://127.0.0.1:8000`.

## Chạy kiểm thử

```powershell
cd backend
php tests/staff-integration.php
php tests/booking-reviews.php
```
