# TEST CASE — ADMIN CONSOLE (`TC-ADM-*`)

| Test Case ID | Feature | Test Scenario | Test Steps | Expected Result | Actual Result | Priority | Test Type | Status | Evidence | Bug ID |
| --- | --- | --- | --- | --- | --- | :---: | --- | :---: | --- | --- |
| **TC-ADM-001** | Bảo vệ route | Khách chưa đăng nhập mở `/admin/dashboard.html` | Mở URL trực tiếp | `302 → /staff/login` | `302 → /staff/login` | P1 | Auth | **Passed** | Live cURL log | — |
| **TC-ADM-002** | Tổng quan KPI | Mở `/admin/dashboard.html` sau đăng nhập | Kiểm tra KPI, biểu đồ, bảng gần đây | `20` phòng, `10` đơn, `6` khách, `17.054.000 ₫`, 0 lỗi JS | Đúng yêu cầu, theme Aurelia Stays | P1 | Functional/UI | **Passed** | `recording_2.mp4` | — |
| **TC-ADM-003** | Thu gọn Sidebar | Click `#collapseSidebar` 2 lần | Click lần 1 (thu) & lần 2 (mở) | Class `.sidebar-collapsed` toggle mượt | Đúng yêu cầu | P2 | UI | **Passed** | `recording_8.mp4` | — |
| **TC-ADM-004** | Popover | Click `#notificationButton` & `#profileButton` | Mở từng popover & đóng | Hiển thị đúng thông báo & menu tài khoản | Đúng yêu cầu | P2 | UI | **Passed** | `recording_8.mp4` | — |
| **TC-ADM-005** | 10 Tab quản trị | Click tuần tự 10 tab sidebar | Click `overview`..`settings` | Chuyển view sạch, 0 tràn ngang, API `200` | Đúng yêu cầu, 0 lỗi JS | P1 | UI/Nav | **Passed** | `recording_8.mp4` | — |
| **TC-ADM-006** | Vị trí nút Refresh | Quan sát `#refreshModule` trên `bookings`/`rooms` | Mở `#bookings` & `#rooms` | Gom sát góc phải trong `.admin-entry-toolbar` | Ban đầu đứng giữa trang; đã sửa & xác minh live | P2 | UI | **Passed** | `recording_2.mp4` | BUG-006 |
| **TC-ADM-007** | Các nút `+ Thêm ...` | Click mở/đóng 5 modal tạo dữ liệu | Click thêm đặt phòng, phòng, khách, nhân viên, dịch vụ | Mở `#adminEntryDialog` đúng field & đóng sạch | 5/5 PASS (không submit lưu DB thật) | P2 | UI | **Passed** | `recording_9.mp4` | — |
| **TC-ADM-008** | Nút `Thay đổi` giá | Click `.admin-entry-edit` dòng đầu tab `pricing` | Mở dialog → đóng | Hiện giá & `%` giảm hiện tại | Đúng yêu cầu | P2 | UI | **Passed** | `recording_9.mp4` | — |
| **TC-ADM-009** | Modal CMS Banner | Click `#openModal` → `#cancelModal` | Mở & huỷ hộp thoại | Mở `#bannerModal` & đóng gọn | Đúng yêu cầu | P2 | UI | **Passed** | `recording_9.mp4` | — |
| **TC-ADM-010** | Làm mới báo cáo | Click `#refreshReport` trên tab `reports` | Click `Cập nhật` | Gọi `GET /admin/api/reports` → `200 OK` | `200 OK` | P2 | Integration | **Passed** | `recording_9.mp4` | — |
| **TC-ADM-011** | Tạo đơn ngày quá khứ | Validation `StoreBookingRequest` | Kiểm tra rules `check_in` | Có `after_or_equal:today` | `required,date,after_or_equal:today` | P1 | Validation | **Passed** | `verify_biz_rules.php` | — |
| **TC-ADM-012** | Lưu/Xoá bản ghi thật | Submit thêm/sửa/xoá phòng, khách, banner | — | Lưu DB & cập nhật bảng | Chưa chạy để bảo toàn DB cloud dùng chung | P2 | Functional | **Not Run** | — | — |
