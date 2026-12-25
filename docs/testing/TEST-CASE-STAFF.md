# TEST CASE — STAFF PORTAL (`TC-STF-*`)

| Test Case ID | Feature | Test Scenario | Test Steps | Expected Result | Actual Result | Priority | Test Type | Status | Evidence | Bug ID |
| --- | --- | --- | --- | --- | --- | :---: | --- | :---: | --- | --- |
| **TC-STF-001** | Cổng đăng nhập | Mở `/staff/login` | Truy cập `/staff/login` | `200 OK`, split card dark-forest Aurelia Stays, 0 lỗi console | `200 OK`, 19/19 request `200`, 0 console msg | P1 | Functional/UI | **Passed** | `recording.mp4` | — |
| **TC-STF-002** | Bảo vệ route | Khách chưa đăng nhập mở `/staff/dashboard.html` | Mở URL trực tiếp | `302 → /staff/login` | `302 → /staff/login` | P1 | Auth | **Passed** | Live cURL log | — |
| **TC-STF-003** | Đồng bộ API | Tải `/staff/api.php` sau đăng nhập | Mở `/staff/dashboard.html` & click `#staffRefresh` | `200 OK`, hiển thị KPI & sơ đồ 5 phòng | Ban đầu `404` do `dev-router.php`; đã sửa & retest `200 OK` | P1 | Integration | **Passed** | `recording_3.mp4` | BUG-004 |
| **TC-STF-004** | Điều hướng tab | Click đủ 7 tab sidebar | Click `overview`, `rooms`, `bookings`, `payments`, `services`, `reviews`, `notifications` | Chuyển view mượt, 0 tràn ngang, 0 lỗi JS | Đúng yêu cầu | P1 | UI/Nav | **Passed** | `recording_8.mp4` | — |
| **TC-STF-005** | Room Detail Drawer | Click `Phòng 201` trên sơ đồ | Click tile `201` → kiểm ảnh → đóng drawer | Drawer mở, ảnh phòng `200 OK`, đóng sạch | Ban đầu ảnh `404` (`/frontend/staff/assets/...`); đã sửa `staff.js` → **`200 OK`** (`naturalWidth: 678`) | P1 | Functional/UI | **Passed** | `recording_9.mp4` | BUG-005 |
| **TC-STF-006** | Đặt phòng tại quầy | Click `Đặt phòng tại quầy` | Mở `#actionDialog` → đóng | Mở form 15 field & đóng sạch | Đúng yêu cầu (không submit DB thật) | P2 | UI | **Passed** | `recording_9.mp4` | — |
| **TC-STF-007** | Lọc sơ đồ & đơn | Dùng 4 tab + 3 select phòng & 6 tab booking | Click từng tab & dropdown lọc | Sơ đồ lọc `5 → 2`, booking đổi tab 0 lỗi JS | Đúng yêu cầu | P2 | Functional | **Passed** | `recording_9.mp4` | — |
| **TC-STF-008** | Liên kết về Client | Kiểm tra `Về trang khách hàng` | Đọc `href` thực tế | Trỏ đúng `/home.html` | `http://127.0.0.1:8000/home.html` | P1 | Navigation | **Passed** | `recording_8.mp4` | — |
| **TC-STF-009** | CSRF Đăng xuất | Kiểm tra `csrf_token` trên form logout | Kiểm tra DOM & test e2e cURL | Token 64 ký tự, logout `302 → /staff/login` | Đúng yêu cầu (không bấm logout trong phiên kiểm tra tab) | P1 | Security | **Passed** | Live cURL log | — |
| **TC-STF-010** | Check-in / Check-out thật | Chuyển trạng thái đơn trên DB thật | Click xác nhận / check-in / check-out | Cập nhật `staff_booking_operations` | Chưa chạy trên đơn thật để bảo toàn DB cloud | P1 | Functional | **Not Run** | — | — |
