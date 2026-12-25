# TEST EXECUTION REPORT — NTTH STAYS

> **Thời điểm tổng hợp:** 25/12/2026  
> **Phiên bản đã kiểm thử:** `Laravel Framework 12.78.0` · `PHP 8.2.12` · `Composer 2.10.2` · `TiDB Cloud Serverless`

## Thống kê tổng hợp

| Chỉ số | Kết quả |
| --- | :---: |
| **Total Test Cases** | **70** |
| **Passed** | **62** |
| **Failed** | **0** |
| **Blocked** | **5** *(không có webhook HMAC, không test tiền thật, không load-test DB dùng chung, CSRF legacy chưa gỡ)* |
| **Not Run** | **3** *(đăng ký gửi OTP thật, check-in/check-out & CRUD ghi/xoá thật trên DB dùng chung)* |
| **Pass Rate** (`Passed / (Passed + Failed)`) | **100%** *(62 / 62 test case đã thực thi đủ điều kiện)* |
| **Bugs Critical** | **1** (`BUG-002` — đã **Fixed & Retested**) |
| **Bugs High** | **2** (`BUG-004`, `BUG-007` — đã **Fixed & Retested**) |
| **Bugs Medium** | **2** (`BUG-003`, `BUG-005` — đã **Fixed & Retested**) |
| **Bugs Low** | **2** (`BUG-001`, `BUG-006` — đã **Fixed & Retested**) |
| **Retested** | **7 / 7** |

## Chi tiết theo từng bộ Test Case

| Tài liệu | Tổng | Passed | Failed | Blocked | Not Run |
| --- | :---: | :---: | :---: | :---: | :---: |
| `TEST-CASE-CLIENT.md` | 13 | 12 | 0 | 0 | 1 |
| `TEST-CASE-STAFF.md` | 10 | 9 | 0 | 0 | 1 |
| `TEST-CASE-ADMIN.md` | 12 | 11 | 0 | 0 | 1 |
| `TEST-CASE-BOOKING.md` | 9 | 8 | 0 | 1 | 0 |
| `TEST-CASE-PAYMENT.md` | 6 | 3 | 0 | 3 | 0 |
| `TEST-CASE-SECURITY.md` | 11 | 10 | 0 | 1 | 0 |
| `TEST-CASE-UI-NAVIGATION.md` | 9 | 9 | 0 | 0 | 0 |
| **Tổng cộng** | **70** | **62** | **0** | **5** | **3** |

## Đề xuất tiếp theo
1. Tạo **database test tách biệt** để tự động hoá bộ PHPUnit/Pest Feature Test (đặc biệt cho 3 case `Not Run` và 1 case concurrency `Blocked`).
2. Hợp nhất nốt 2 form legacy còn miễn CSRF của Laravel (`booking.html`, `staff/logout.html`).
3. Commit sạch nhánh `feat/aurelia-blade-rebuild` sau khi rà soát.
