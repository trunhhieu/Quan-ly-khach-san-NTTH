# BUG REPORT — NTTH STAYS

| Bug ID | Title | Module | Severity | Priority | Root Cause | Fix Status | Retest Result |
| --- | --- | --- | :---: | :---: | --- | :---: | :---: |
| **BUG-001** | Lỗi mã hoá `Nguy?? n Minh Anh` ở Sổ lưu bút trang chủ | Client / DB | Low | P3 | Giá trị `users.DisplayName (Id=1)` trong TiDB bị lỗi ký tự | **Fixed** (cập nhật UTF-8 + flush cache) | **Passed** (`recording_4.mp4`) |
| **BUG-002** | `ReferenceError: Cannot access 'box' before initialization` trên chi tiết phòng | Client JS | Critical | P1 | Đặt listener `#bkSubmitBtn` dùng `box` trước dòng `const box` | **Fixed** (`show.blade.php:240–249`) | **Passed** (`recording_7.mp4`) |
| **BUG-003** | Trang `/support` lộ link `/lookup` cho khách vãng lai | Client / Auth | Medium | P2 | Chưa kiểm tra `session()->has('employee_id')` ở `support.blade.php` | **Fixed** (đổi sang `/my-bookings` cho khách) | **Passed** (`recording.mp4`) |
| **BUG-004** | `GET /staff/api.php` trả `404` trên local server | Staff / Router | High | P1 | `backend/dev-router.php` thiếu rule dispatch legacy PHP như `.htaccess` | **Fixed** (`dev-router.php:26–39`) | **Passed** (`recording_3.mp4`) |
| **BUG-005** | Ảnh phòng trong `#detailDrawer` Staff bị `404` | Staff UI | Medium | P2 | Dùng `src="../${imagePath}"` trong `staff.js:191` | **Fixed** (dùng `new URL(imagePath, window.HotelApp?.root)`) | **Passed** (`recording_9.mp4`) |
| **BUG-006** | Nút `Làm mới dữ liệu` bị đẩy ra giữa `.page-heading` Admin | Admin UI | Low | P3 | 3 flex child trực tiếp trong `.page-heading` | **Fixed** (gom vào `.admin-entry-toolbar`) | **Passed** (`recording_2.mp4`) |
| **BUG-007** | `RoomAvailabilityService` chưa loại trừ `CheckedOutAt` (`BIZ-02`) | Booking | High | P1 | Chưa đồng bộ điều kiện trả phòng sớm với `RoomDetailController` | **Fixed** (`RoomAvailabilityService.php`) | **Passed** (`php -l` + code audit) |
