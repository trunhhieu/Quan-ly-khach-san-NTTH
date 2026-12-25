# TEST CASE — SECURITY (`TC-SEC-*`)

| Test Case ID | Feature | Test Scenario | Expected Result | Actual Result | Priority | Test Type | Status | Evidence |
| --- | --- | --- | --- | --- | :---: | --- | :---: | --- |
| **TC-SEC-001** | Dependency Audit | Chạy `composer audit` sau cập nhật `SEC-01` | 0 security advisories | `No security vulnerability advisories found.` (40 → 0) | P1 | Security | **Passed** | `SECURITY-FIX-REPORT.md` |
| **TC-SEC-002** | Security Headers | Gọi `GET /` | Có đủ 4 header bảo mật | `nosniff`, `SAMEORIGIN`, `strict-origin-when-cross-origin`, `Permissions-Policy` | P1 | Security | **Passed** | Live HTTP header check |
| **TC-SEC-003** | Bảo vệ `.env` | `GET /backend/.env` & `git check-ignore` | `403` & gitignored | `403 Forbidden`, `.gitignore:1:/backend/.env` | P1 | Security | **Passed** | Live cURL log |
| **TC-SEC-004** | Path Traversal | `GET /assets/../../backend/.env` | `403 Forbidden` | `403 Forbidden` | P1 | Security | **Passed** | Live cURL log |
| **TC-SEC-005** | SQL Injection | `GET /rooms?province=' OR 1=1--&min_price=abc` | Không lỗi SQL/500, parameter binding | `200 OK` | P1 | Security | **Passed** | Live cURL log |
| **TC-SEC-006** | XSS JSON | Dữ liệu testimonial trong thẻ `<script>` | Hex-escape ký tự đặc biệt | Đã thêm `JSON_HEX_TAG\|AMP\|APOS\|QUOT` ở `home.blade.php:228` | P1 | Security | **Passed** | Code audit |
| **TC-SEC-007** | Guard Admin/Staff | Khách chưa đăng nhập vào `/admin/*`, `/staff/*`, `/lookup` | `302 → /staff/login` | Đúng cả 5 endpoint | P1 | Auth | **Passed** | Live cURL log |
| **TC-SEC-008** | CSRF API Admin | `POST /admin/api/bookings` không CSRF/Auth | `419 Page Expired` | `419 Page Expired` | P1 | Security | **Passed** | Live cURL log |
| **TC-SEC-009** | Allowlist cột SQL | Truyền cột ngoài allowlist vào `RoomAvailabilityService` | Ném `InvalidArgumentException` | Đã kiểm tra allowlist `['rooms.Address','r.Address','Address']` | P2 | Security | **Passed** | `php -l` + code audit |
| **TC-SEC-010** | ID giả trên URL | `GET /room-detail.html?id=999999` | `404 Not Found` | `404 Not Found` | P2 | Security | **Passed** | Live cURL log |
| **TC-SEC-011** | Hợp nhất CSRF legacy | Xoá `except: ['booking.html', 'staff/logout.html']` | Không cần ngoại lệ CSRF | Tạm giữ do form tĩnh legacy dùng `csrf_token` (đã mitigated bằng `hash_equals`) | P2 | Security | **Blocked** | `SECURITY-FIX-REPORT.md` |
