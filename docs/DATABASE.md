# Cơ sở dữ liệu — NTTH Stays

- **DBMS:** TiDB Cloud Serverless (tương thích MySQL 8, bắt buộc TLS)
- **Database:** `Quanlykhachsan`
- **Schema gốc:** `backend/database/sql/schema.sql` (16 bảng)

## Các bảng nghiệp vụ chính

| Bảng | Vai trò | Khoá / Ghi chú quan trọng |
| --- | --- | --- |
| `branches` | Chi nhánh khách sạn (5 tỉnh/thành) | `Address` làm chuẩn liên kết cơ sở |
| `rooms` | Danh sách phòng | PK `Id`, unique `RoomNumber`, `Status` (`Available`/`Maintenance`/`Inactive`) |
| `roomprices` | Giá & `%` giảm theo `(Address, RoomTier)` | Tự tính giá gốc/giảm trên Backend |
| `roomimages` | Bộ ảnh từng phòng | `RoomId` → `rooms.Id` |
| `services` / `serviceprices` | Dịch vụ đi kèm & đơn giá theo chi nhánh | Tính theo `(số khách × số đêm)` |
| `users` | Tài khoản khách hàng | `Id`, `Username`, `Email`, `DisplayName` (UTF-8mb4) |
| `employees` | Nhân viên & Admin | `Position`, `WorkAddress`, `Status` |
| `bookings` | Đơn đặt phòng | PK `Id`, `UserId`, `RoomId`, `CheckInDate`, `CheckOutDate`, `TotalAmount`, `BookingStatus`, `PaymentStatus` |
| `bookingservices` | Dịch vụ đính kèm theo đơn | `BookingId`, `ServiceId`, `GuestCount` |
| `reviews` | Đánh giá sau lưu trú | Gắn `BookingId` / `RoomId` / `UserId` |
| `banners` | Banner trang chủ (CMS) | `sort_order`, `is_active` |

## Eloquent Models chuẩn hoá
- `app/Models/Booking.php`: `$fillable`, `$casts` (`decimal:2`, `date`, `datetime`), quan hệ `room()`, `user()`, scope `active()`.
- `app/Models/Room.php`: `$fillable`, `$casts` (`HasBalcony => boolean`), quan hệ `bookings()`, scope `available()`.

## Lưu ý vận hành
- Tên bảng trên Linux/TiDB phân biệt hoa/thường — luôn dùng lowercase (`rooms`, `bookings`, `users`, ...).
- Không chạy `DROP`/migration phá dữ liệu trên TiDB Cloud dùng chung của nhóm.
