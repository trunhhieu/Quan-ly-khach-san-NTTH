# TEST CASE — BOOKING BUSINESS LOGIC (`TC-BKG-*`)

| Test Case ID | Feature | Test Scenario | Expected Result | Actual Result | Priority | Test Type | Status | Evidence | Bug ID |
| --- | --- | --- | --- | --- | :---: | --- | :---: | --- | --- |
| **TC-BKG-001** | Tính giá Backend | Khách gửi form đặt phòng có dịch vụ | Backend tự tính lại giá từ `roomprices` & `serviceprices`, bỏ qua giá giả | Đã xác minh trong `RoomDetailController::book()` | P1 | Business | **Passed** | Code audit | — |
| **TC-BKG-002** | Chống đặt trùng | Hai khách cùng đặt phòng cuối cùng | Dùng `DB::transaction()` + `lockForUpdate()` ở cả Client & Admin | Đã xác minh code cả `RoomDetailController` & `AdminDataController` | P1 | Concurrency | **Passed** | Code audit | — |
| **TC-BKG-003** | Quy tắc giao ngày | Đơn A `10→12` và Đơn B `12→14` | Được phép dùng chung 1 phòng (`CheckIn < out AND CheckOut > in`) | Đúng công thức tại `RoomAvailabilityService` & `RoomDetailController` | P1 | Business | **Passed** | Code audit | — |
| **TC-BKG-004** | Trả phòng sớm | Đơn `Confirmed` đã có `CheckedOutAt` | Không còn chiếm giữ phòng cho cả Client & Admin | Đã sửa `RoomAvailabilityService.php` (`BIZ-02`) | P1 | Business | **Passed** | `php -l` + code audit | BUG-007 |
| **TC-BKG-005** | Huỷ đơn đã thanh toán | Khách cố huỷ đơn `PaymentStatus='Paid'` | Backend & Policy từ chối, UI ẩn nút huỷ | `BookingPolicy::cancel()` → `blocked`, `UPDATE` có `PaymentStatus <> 'Paid'` | P1 | Business | **Passed** | `verify_biz_rules.php` | — |
| **TC-BKG-006** | Huỷ đơn chưa thanh toán | Khách huỷ đơn `Unpaid` chưa check-in | Cho phép huỷ | `BookingPolicy::cancel()` → `allowed` | P1 | Business | **Passed** | `verify_biz_rules.php` | — |
| **TC-BKG-007** | Đặt phòng vãng lai | Không đăng nhập vẫn đặt phòng | Cho phép (`UserId = NULL`) theo xác nhận chủ dự án | Giữ nguyên hành vi đúng yêu cầu | P2 | Business | **Passed** | Code audit | — |
| **TC-BKG-008** | Lưu chi nhánh đánh giá | Khách gửi review sau check-out | Lưu đúng `Address` để hiện trên Staff Dashboard | Đã sửa `BookingReviewService.php` (`BIZ-01`) | P1 | Business | **Passed** | `php -l` + code audit | — |
| **TC-BKG-009** | Load test đồng thời | Bắn song song 2 POST tạo đơn thật trên TiDB Cloud | Chỉ 1 đơn thành công | Không chạy để tránh tạo đơn rác trên DB cloud dùng chung | P2 | Load/Concurrency | **Blocked** | — | — |
