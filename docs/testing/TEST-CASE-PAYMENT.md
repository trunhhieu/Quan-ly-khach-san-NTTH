# TEST CASE — PAYMENT (`TC-PAY-*`)

| Test Case ID | Feature | Test Scenario | Expected Result | Actual Result | Priority | Test Type | Status | Evidence |
| --- | --- | --- | --- | --- | :---: | --- | :---: | --- |
| **TC-PAY-001** | Config VietQR | Tách cấu hình sang `config/vietqr.php` | Đọc qua `VietQrService`, không gọi `env()` trong Controller | Đã chuyển cả 3 controller (`Account`, `BookingLookup`, `Invoice`) | P1 | Architecture | **Passed** | `php -l` + code audit |
| **TC-PAY-002** | Bảo vệ hoá đơn | Khách chưa đăng nhập mở `/bookings/1/invoice` | `302 → /?login=1` | `302 → /?login=1` | P1 | Security | **Passed** | Live cURL log |
| **TC-PAY-003** | Chống giá giả | Không tin trạng thái/số tiền từ trình duyệt | Backend chỉ lấy `TotalAmount` từ DB khi sinh VietQR | Đã xác minh trong `VietQrService` & `InvoiceController` | P1 | Security | **Passed** | Code audit |
| **TC-PAY-004** | Giao dịch chuyển khoản thật | Quét QR & chuyển tiền thật | Đối soát tự động | Không thực hiện giao dịch tiền thật | P1 | Integration | **Blocked** | — |
| **TC-PAY-005** | Webhook chữ ký HMAC | Kiểm thử callback cổng thanh toán | Từ chối chữ ký sai | Dự án dùng VietQR + đối soát thủ công, chưa có webhook | P2 | Security | **Blocked** | — |
| **TC-PAY-006** | Replay callback | Gửi callback lặp nhiều lần | Idempotency | Chưa có webhook cổng thanh toán | P2 | Security | **Blocked** | — |
