# Kiến trúc dự án NTTH Hotel

Tài liệu mô tả cấu trúc thư mục, phân tầng trách nhiệm và các quy ước đang áp dụng trong dự án.

## 1. Cấu trúc tổng thể

```text
.
├── .github/workflows/ci.yml    # CI: Composer validate, php -l, SQLite integration tests
├── .htaccess                   # Apache/XAMPP rewrite rules & chặn truy cập trực tiếp backend/
├── index.php                   # Entry point web root chuyển tiếp vào backend/public/index.php
├── README.md                   # Hướng dẫn cài đặt & chạy nhanh
├── docs/
│   └── ARCHITECTURE.md         # Tài liệu kiến trúc này
├── backend/                    # Laravel 12 application root
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Admin/      # API & trang quản trị (middleware: admin)
│   │   │   │   ├── Api/        # REST API công khai & xác thực
│   │   │   │   ├── Client/     # Route giao diện khách hàng
│   │   │   │   └── Staff/      # Trang nhân viên (middleware: staff)
│   │   │   ├── Middleware/     # EnsureUserIsAdmin, EnsureUserIsStaff, SyncLegacySession
│   │   │   └── Requests/       # Form request validation
│   │   ├── Models/             # Eloquent models (Banner, Booking, Employee, Room, User)
│   │   ├── Services/           # Service layer Laravel (RoomCatalogService, LegacyAuthService)
│   │   └── Legacy/             # Domain services/models cũ đang được tách dần
│   ├── config/                 # Cấu hình Laravel (hỗ trợ MYSQL_ATTR_SSL_CA)
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   ├── seeders/
│   │   └── sql/
│   │       ├── schema.sql      # Schema chuẩn (16 bảng) + seed mẫu
│   │       └── patches/        # 6 file SQL bổ sung lịch sử
│   ├── legacy/                 # Các trang & endpoint PHP cũ (customer/, includes/, routes/, staff/)
│   ├── public/                 # Laravel public entry
│   ├── resources/views/        # Blade views
│   ├── routes/                 # web.php, api.php, staff.php, admin.php, console.php
│   ├── storage/                # Cache, session, logs (writable)
│   ├── tests/                  # Integration tests trên SQLite in-memory
│   ├── dev-router.php          # Router chạy nhanh bằng php -S (không cần XAMPP)
│   ├── .env.example            # Mẫu biến môi trường
│   └── composer.json
└── frontend/
    ├── assets/
    │   ├── css/                # Stylesheets dùng chung (design tokens Navy/Gold/Ivory)
    │   ├── js/                 # Scripts phía khách hàng
    │   ├── images/             # Banners, ảnh phòng, avatars, logo
    │   └── staff/              # CSS/JS riêng cho không gian nhân viên
    ├── client/pages/           # HTML tĩnh khách hàng (home.html, ...)
    ├── staff/pages/            # Dashboard nhân viên
    └── admin/pages/            # Dashboard & quản lý banner admin (bảo vệ bởi Laravel auth)
```

## 2. Luồng xử lý request

```mermaid
flowchart LR
    B[Browser] --> R[Apache .htaccess / dev-router.php]
    R -->|Static assets| FE[frontend/assets/*]
    R -->|Direct /backend/*| F[403 Forbidden]
    R -->|App & API routes| L[index.php -> Laravel 12]
    L --> C[Controllers & Middleware]
    C --> DB[(MySQL / TiDB Cloud)]
    C --> CA[(Cache 60s cho /api/home)]
```

## 3. Quy ước & khuyến nghị tiếp theo

- **Naming**: dùng `kebab-case` cho tên file CSS/JS/PHP mới; giữ tên bảng SQL chữ thường (`rooms`, `roomprices`, `bookings`...) để tương thích Linux MySQL.
- **Bảo mật**: không commit `backend/.env`; mọi truy vấn DB dùng prepared statements; trang `/admin/*` luôn đi qua middleware `admin`.
- **Tối ưu kết nối DB**: các controller Laravel dùng chung `DB::connection()->getPdo()` và `legacy-database.php` tái sử dụng PDO theo request để tránh handshake TLS thừa tới DB cloud.
- **Việc nên chuẩn hoá dần**:
  - Đổi tên `Room-filter.css` / `Room-filter.js` sang `room-filter.*` sau khi cập nhật đồng bộ tất cả file Blade/HTML/PHP tham chiếu.
  - Chuyển dần các file trong `backend/legacy/` sang Controllers + Blade/API chuẩn Laravel.
