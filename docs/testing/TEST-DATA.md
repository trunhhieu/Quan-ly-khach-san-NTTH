# TEST DATA — NTTH STAYS

> **Lưu ý bảo mật:** Không lưu mật khẩu production hoặc secret từ `backend/.env` trong tài liệu kiểm thử.

## 1. Tài khoản demo kiểm thử
| Vai trò | Username | Trang đăng nhập | Phạm vi |
| --- | --- | --- | --- |
| **Admin** | `admin` | `/staff/login` hoặc `/admin/login` | Toàn hệ thống (5 chi nhánh, 20 phòng) |
| **Staff** | `staff_hn` | `/staff/login` | Cơ sở Hà Nội (`55 Giải Phóng, Hai Bà Trưng, Hà Nội` — 5 phòng) |
| **Staff khác** | `staff_dn`, `staff_hcm`, `staff_nt`, `staff_dl` | `/staff/login` | Các chi nhánh tương ứng |
| **Customer** | `khachhang` | `/login` | Hồ sơ & lịch sử đặt phòng cá nhân |

*(Mật khẩu demo được nhóm lưu nội bộ trong hướng dẫn triển khai; không ghi plaintext tại đây.)*

## 2. Snapshot dữ liệu thực tế (TiDB Cloud `Quanlykhachsan`)
- **Chi nhánh (`branches`):** 5 (Hà Nội, Đà Nẵng, TP. Hồ Chí Minh, Nha Trang, Đà Lạt).
- **Phòng (`rooms`):** 20 phòng (`19 Available`, `1 Maintenance`, `0 Inactive`).
  - Mẫu phòng test chi tiết: `id=16` (Nha Trang, có gallery 3 ảnh, 3 phòng liên quan, 2×2 dịch vụ).
  - Mẫu phòng Staff HN: Tầng 2 (`201`, `202`), Tầng 3 (`301`), Tầng 4 (`402`), Tầng 5 (`502`).
- **Đơn đặt phòng (`bookings`):** 10 đơn (`8 Confirmed/Paid`, `1 Confirmed/Unpaid`, `1 Cancelled/Unpaid`; 1 đơn `UserId = NULL`).
- **Giá phòng (`roomprices`):** 19 cấu hình (`18/19` có `DiscountPercent > 0`).
- **Đánh giá (`reviews`):** 10 bản ghi (`Id=1` tên khách `Nguyễn Minh Anh` đã sửa lỗi mã hoá).

## 3. Dữ liệu giả lập / kiểm thử biên
- **Payload kiểm thử ngày:** `check_in=2026-12-26`, `check_out=2026-12-28` (2 đêm).
- **Payload kiểm thử giao ngày hợp lệ:** Đơn A `10→12`, Đơn B `12→14`.
- **Payload ID không tồn tại:** `id=999999`.
- **Payload SQLi/kiểu sai (chỉ đọc):** `province=' OR 1=1--`, `min_price=abc`, `max_price=-100`.
- **Payload Path Traversal (chỉ đọc):** `/backend/.env`, `/assets/../../backend/.env`.
