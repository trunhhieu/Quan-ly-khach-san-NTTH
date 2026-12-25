# TEST CASE — CLIENT STOREFRONT (`TC-CLI-*`)

| Test Case ID | Feature | Test Scenario | Test Steps | Expected Result | Actual Result | Priority | Test Type | Status | Evidence | Bug ID |
| --- | --- | --- | --- | --- | --- | :---: | --- | :---: | --- | --- |
| **TC-CLI-001** | Trang chủ | Tải trang chủ & theme Aurelia Stays | Mở `/` trên Chrome | `200 OK`, `#173f35`/`#f8f6f1`/`#c5a46d`, 12/12 ảnh OK, 0 tràn ngang | Đúng yêu cầu, 0 lỗi JS, 36/36 request `200` | P1 | Functional/UI | **Passed** | `recording.mp4` | — |
| **TC-CLI-002** | Sổ lưu bút | Hiển thị tiếng Việt chuẩn UTF-8 | Cuộn xuống mục SỔ LƯU BÚT | Hiển thị `Nguyễn Minh Anh · Phòng 301` | Ban đầu lỗi `Nguy?? n Minh Anh`; đã sửa DB & retest OK | P2 | Functional/UI | **Passed** | `recording_4.mp4` | BUG-001 |
| **TC-CLI-003** | Danh sách phòng | Mở `/rooms` & lọc dropdown | Click dropdown `Sắp xếp theo` & `Hạng phòng` | Mở menu styled, chọn & đóng gọn, 19/19 ảnh OK | Đúng yêu cầu, 0 lỗi JS, 33/33 request `200` | P1 | Functional/UI | **Passed** | `recording_5.mp4` | — |
| **TC-CLI-004** | Bộ lọc giá | Kéo slider `#auMaxPriceRange` | Kéo `4000000 → 2000000` | Đồng bộ `#auMaxPriceInput` và nhãn `2.000.000 ₫` | Đồng bộ chính xác tức thời | P2 | Functional | **Passed** | `recording_5.mp4` | — |
| **TC-CLI-005** | Chi tiết phòng | Mở `/room-detail.html?id=16` | Click card phòng `id=16` | Gallery 3 ảnh, 3 phòng cùng chi nhánh, dịch vụ 2×2 không cuộn | 7/7 ảnh OK, 0 tràn ngang, 0 console error | P1 | Functional/UI | **Passed** | `recording_7.mp4` | — |
| **TC-CLI-006** | Lightbox ảnh | Mở/chuyển/đóng ảnh phòng | Click ảnh → `#auLbNext` → `#auLbPrev` → `#auLbClose` | Mở dialog, đổi ảnh, đóng gọn | Hoạt động đúng 100% | P2 | UI | **Passed** | `recording_6.mp4` | — |
| **TC-CLI-007** | Tính giá trực tiếp | Chọn checkbox dịch vụ | Tick dịch vụ đầu tiên trên `id=16` | `#bkSvcSum` và `#bkTotal` tự cộng | Ban đầu lỗi `ReferenceError`; đã sửa & retest (`0→240.000 ₫`, `3.402.000→3.642.000 ₫`) | P1 | Functional | **Passed** | `recording_7.mp4` | BUG-002 |
| **TC-CLI-008** | Hỗ trợ (`/support`) | CTA cuối trang với khách vãng lai | Mở `/support` chưa đăng nhập | CTA dẫn `/my-bookings`, ẩn `/lookup` | Đúng yêu cầu, 27/27 request `200` | P1 | Functional/Auth | **Passed** | `recording.mp4` | BUG-003 |
| **TC-CLI-009** | Dịch vụ / Chính sách | Mở `/services` & `/policies` | Click menu/footer tương ứng | `200 OK`, đồng bộ giao diện | `200 OK` | P2 | Functional | **Passed** | `recording_5.mp4` | — |
| **TC-CLI-010** | Đăng nhập / Đăng ký | Mở `/login` & chuyển `/register` | Click `Đăng nhập` → link đăng ký | `200 OK`, form sạch | `200 OK` | P1 | Functional | **Passed** | `recording_5.mp4` | — |
| **TC-CLI-011** | UI Kit | Mở `/design-system` | Truy cập trực tiếp URL | `200 OK`, đủ 6 mục component thật, `design-tokens.css?v=1` | `200 OK`, 26/26 request `200`, 0 lỗi JS | P3 | UI | **Passed** | `recording_4.mp4` | — |
| **TC-CLI-012** | Lịch sử & Hồ sơ | Khách chưa đăng nhập vào `/my-bookings`, `/profile`, `/change-password` | Mở URL trực tiếp | `302 → /login` | `302 → /login` cả 3 URL | P1 | Auth | **Passed** | Live cURL log | — |
| **TC-CLI-013** | Đăng ký tài khoản mới | Submit form đăng ký OTP thật | Nhập email thật & xác thực OTP | Tạo tài khoản & gửi OTP | Không thực hiện để tránh gửi email thật ngoài môi trường test | P2 | Functional | **Not Run** | — | — |
