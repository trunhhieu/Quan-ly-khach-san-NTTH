# Database

Cấu trúc thư mục cơ sở dữ liệu theo chuẩn dễ quản lý:

```text
database/
├── factories/          # Laravel factories (chờ chuẩn hoá Eloquent)
├── migrations/         # Laravel migrations (chưa tạo để tránh lệch DB gốc)
├── seeders/            # Laravel seeders
└── sql/
    ├── schema.sql      # Schema đầy đủ (16 bảng) + dữ liệu mẫu tương thích MySQL 8 / TiDB Cloud
    └── patches/        # Các bản vá SQL lịch sử tăng dần
        ├── booking-contact-name.sql
        ├── booking-expiration.sql
        ├── counter-booking-guest.sql
        ├── employee-positions.sql
        ├── room-tier.sql
        └── service-prices.sql
```

## Thiết lập nhanh

1. Tạo database `Quanlykhachsan` (`utf8mb4_unicode_ci`) trên MySQL/MariaDB hoặc TiDB Cloud.
2. Import `sql/schema.sql`.
3. Cập nhật `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` trong `backend/.env`.
   - Nếu dùng DB cloud yêu cầu TLS (như TiDB Cloud), thêm `MYSQL_ATTR_SSL_CA` trỏ tới file CA bundle (ví dụ `C:/xampp/apache/bin/curl-ca-bundle.crt`).

> Lưu ý: TiDB Cloud Serverless không hỗ trợ MySQL `EVENT` (`patches/booking-expiration.sql`); ứng dụng đã có lọc hết hạn `Pending` sau 1 giờ ngay trong tầng query (`RoomCatalogService`).
