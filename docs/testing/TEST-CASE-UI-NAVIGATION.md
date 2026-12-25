# TEST CASE — UI, CLICK & NAVIGATION (`TC-UI-*`, `TC-NAV-*`)

| Test Case ID | Feature | Test Scenario | Expected Result | Actual Result | Priority | Test Type | Status | Evidence |
| --- | --- | --- | --- | --- | :---: | --- | :---: | --- |
| **TC-NAV-001** | Header Logo | Click `NTTH STAYS` | Về `/` | `200 OK` | P1 | Navigation | **Passed** | `recording_5.mp4` |
| **TC-NAV-002** | Anchor trang chủ | Click `Điểm đến` & `Ưu đãi` | Cuộn tới `#destinations` / `#offers` | Đúng anchor & hash | P2 | Navigation | **Passed** | `recording_5.mp4` |
| **TC-NAV-003** | Menu `Đặt phòng` / `Dịch vụ` | Click từ Header | `/rooms` & `/services` → `200 OK` | Đúng URL & nội dung | P1 | Navigation | **Passed** | `recording_5.mp4` |
| **TC-NAV-004** | Link chân trang | Click `Chính sách` & `Hỗ trợ` | `/policies` & `/support` → `200 OK` | Đúng URL & nội dung | P2 | Navigation | **Passed** | `recording_5.mp4` |
| **TC-NAV-005** | Giữ query khi quay lại | Click `← Quay lại` trên `id=16` | Giữ `province`, `check_in`, `check_out` | Đúng URL `/rooms.html?province=Nha+Trang&...` | P1 | Navigation | **Passed** | `recording_6.mp4` |
| **TC-UI-001** | Menu mobile + Escape | Mở `#auMenuToggle` ở `390×844` rồi nhấn `Escape` | Đóng `#auMobileNav`, `aria-expanded="false"` | Ban đầu không đóng; đã sửa `aurelia.js?v=3` & retest OK | P2 | UI/A11y | **Passed** | `recording_7.mp4` |
| **TC-UI-002** | Zero dead links | Quét toàn bộ 33 file view/HTML | `0` `href=""`, `0` `href="javascript:"` | `0 / 0` (chỉ 2 `href="#"` switch modal hợp lệ) | P2 | UI | **Passed** | `UI-NAVIGATION-CLICK-AUDIT.md` |
| **TC-UI-003** | Chống double-submit | Kiểm tra `#bkSubmitBtn` trên `show.blade.php` | Nút tồn tại, disable khi submit | `disabled: false` khi nghỉ, đã gắn listener `submit` | P1 | UI | **Passed** | `recording_6.mp4` |
| **TC-UI-004** | Responsive desktop/mobile | Kiểm tra tràn ngang Client, Admin, Staff, UI Kit | `scrollWidth <= innerWidth` | Đạt 100% trên mọi màn hình đã test | P1 | UI | **Passed** | `recording.mp4`..`recording_9.mp4` |
