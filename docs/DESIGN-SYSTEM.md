# NTTH Stays — Design System Documentation (Aurelia Stays v2.0)

> **Single Source of Truth:** [`frontend/assets/css/design-tokens.css`](../frontend/assets/css/design-tokens.css)  
> **UI Kit trực quan:** `GET /design-system` (sử dụng trực tiếp Blade Components thật tại `backend/resources/views/components/ui/*`).

---

## 1. Tổng quan thiết kế

Ngôn ngữ thiết kế **Aurelia Stays** hướng tới tinh thần khách sạn nghỉ dưỡng cao cấp: **sang trọng, điềm tĩnh, dễ đọc tiếng Việt** và nhất quán trên cả 3 phân hệ:
- **Client Storefront** (`layouts/client.blade.php` → `design-tokens.css` + `aurelia.css`)
- **Staff Portal** (`frontend/staff/pages/dashboard.html` → `design-tokens.css` + `design-system.css` + `staff.css`)
- **Admin Console** (`frontend/admin/pages/dashboard.html` → `design-tokens.css` + `design-system.css` + `admin-figma.css`)

---

## 2. Color System (`:root`)

| Nhóm | Token | Giá trị | Công dụng |
| --- | --- | --- | --- |
| Primary | `--ds-primary` | `#173f35` | Sidebar, tiêu đề chính, nút Primary, KPI |
| Primary Hover | `--ds-primary-hover` | `#255649` | Hover nút Primary |
| Primary Active | `--ds-primary-active` | `#102d26` | Nhấn giữ nút Primary |
| Accent (Gold) | `--ds-accent` | `#c5a46d` | Active indicator, focus ring, biểu đồ, nhấn thương hiệu |
| Accent Ink | `--ds-accent-ink` | `#78592e` | Kicker/eyebrow đạt độ tương phản trên nền sáng |
| Background | `--ds-bg` | `#f8f6f1` | Nền tổng thể (Ivory) |
| Warm Surface | `--ds-bg-warm` | `#f2eee5` | Header bảng, nền chip/pill |
| Surface | `--ds-surface` | `#ffffff` | Card, panel, modal, topbar |
| Text Primary | `--ds-text` | `#222924` | Văn bản chính |
| Text Secondary | `--ds-text-secondary` | `#555e56` | Mô tả, label phụ |
| Text Muted | `--ds-text-muted` | `#788078` | Placeholder, chú thích |
| Border | `--ds-border` | `#e3dfd5` | Viền mảnh card, bảng, topbar |
| Success | `--ds-success` / `-bg` | `#1e6b52` / `#e9f4ef` | Đã xác nhận, đã thanh toán, đang trống |
| Warning | `--ds-warning` / `-bg` | `#8c6223` / `#faf2e2` | Chờ xác nhận, chờ thanh toán, bảo trì |
| Error | `--ds-error` / `-bg` | `#9e3d35` / `#fbeceb` | Đã huỷ, lỗi validation, hành động Danger |
| Info | `--ds-info` / `-bg` | `#28577a` / `#edf4f8` | Đang lưu trú, thông tin hướng dẫn |

---

## 3. Typography System

- **Display / Headings / Brand:** `--ds-font-display` (`"Playfair Display", Georgia, serif`)
- **UI / Body / Tables / Numbers:** `--ds-font-sans` (`"Be Vietnam Pro", "Inter", system-ui, sans-serif`)
- Luôn bật `font-variant-numeric: tabular-nums` cho giá tiền, KPI, mã đơn và cột số liệu.
- Scale: `--ds-text-display`, `--ds-text-h1`, `--ds-text-h2`, `--ds-text-h3`, `--ds-text-h4`, `--ds-text-body-lg`, `--ds-text-body` (`15px`), `--ds-text-body-sm`, `--ds-text-caption`, `--ds-text-label`.

---

## 4. Spacing, Border Radius & Shadows

- **Spacing:** `--space-1` (`4px`), `--space-2` (`8px`), `--space-3` (`12px`), `--space-4` (`16px`), `--space-5` (`20px`), `--space-6` (`24px`), `--space-8` (`32px`), `--space-10` (`40px`), `--space-12` (`48px`), `--space-14` (`64px`), `--space-16` (`80px`).
- **Radius:** `--radius-sm` (`6px`), `--radius-md` (`8px`), `--radius-lg` (`12px`), `--radius-xl` (`16px`), `--radius-full` (`9999px`).
- **Shadows:** `--shadow-sm`, `--shadow-md`, `--shadow-lg`, `--shadow-card`, `--shadow-card-hover`, `--shadow-modal`.

---

## 5. Blade Component Library (`backend/resources/views/components/ui/`)

| Component | Props chính | Mô tả |
| --- | --- | --- |
| `<x-ui.button>` | `variant`, `size`, `href`, `type`, `loading`, `disabled` | Nút bấm hoặc link chuẩn 6 biến thể (`primary`, `secondary`, `outline`, `ghost`, `danger`, `link`) |
| `<x-ui.input>` | `name`, `label`, `type`, `value`, `placeholder`, `helper`, `error`, `required`, `disabled` | Input kèm label, helper text và trạng thái lỗi |
| `<x-ui.card>` | `padding` (`sm\|md\|lg`), `hoverable` | Thẻ nội dung chuẩn viền mảnh & đổ bóng nhẹ |
| `<x-ui.badge>` | `variant` (`success\|warning\|danger\|info\|gold\|neutral`) | Nhãn trạng thái dạng pill |
| `<x-ui.booking-status>` | `status` | Map tự động trạng thái đơn/phòng/thanh toán sang tiếng Việt + màu chuẩn |
| `<x-ui.price-display>` | `price`, `originalPrice`, `discount`, `suffix` | Hiển thị giá VND `tabular-nums`, giá gốc gạch ngang và badge giảm giá |
| `<x-ui.alert>` | `variant` (`success\|warning\|error\|info`), `title` | Hộp thông báo trạng thái |
| `<x-ui.empty-state>` | `title`, `description`, `actionLabel`, `actionUrl` | Trạng thái rỗng kèm nút hành động |

### Ví dụ sử dụng

```blade
<x-ui.card hoverable="true">
    <x-ui.booking-status :status="$booking->BookingStatus" />
    <x-ui.price-display :price="$finalPrice" :original-price="$basePrice" :discount="$discount" />
    <x-ui.button variant="primary" :href="route('rooms.index')">Đặt phòng ngay</x-ui.button>
</x-ui.card>
```

---

## 6. Layout & Responsive Rules

- **Container:** `--ds-container-max: 1440px`, `--ds-container-pad: clamp(20px, 5vw, 72px)`.
- **Breakpoints chuẩn:**
  - Mobile: `360px – 480px`
  - Tablet: `768px`
  - Laptop: `1024px – 1440px`
  - Desktop: `>= 1440px`
- **Accessibility & Motion:** Tất cả control tương tác đều có `:focus-visible` màu vàng `--ds-accent` và tôn trọng `prefers-reduced-motion: reduce`.

---

## 7. Quy tắc CSS & Mở rộng component mới

1. Luôn dùng tiền tố `.ds-*` cho primitive dùng chung; dùng `--ds-*` tokens thay vì mã hex cứng.
2. Không tạo framework CSS trùng lặp hoặc thêm `!important` tùy tiện.
3. Khi tạo Blade component mới: đặt trong `resources/views/components/ui/`, khai báo `@props`, **không nhét query DB hoặc logic nghiệp vụ** vào component UI.
4. Bổ sung ví dụ minh họa component mới vào trang `/design-system` để đội ngũ dễ đối chiếu.
