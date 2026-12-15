# Nhân viên NTTH Hotel

Đăng nhập từ ô đăng nhập chung trên trang khách hàng bằng tài khoản trong `employees`. Chỉ tài khoản `Status = Active` được vào `/staff/`.

## Dữ liệu thật

- Cơ sở được xác định bằng `TRIM(employees.WorkAddress) = TRIM(rooms.Address)`; để trống WorkAddress sẽ bị chặn thao tác và hiển thị lỗi cấu hình. Không có dữ liệu minh họa dự phòng.
- Phòng và giá lấy từ `rooms`, `roomprices`.
- Đơn, thông tin liên hệ và khách lấy từ `bookings`, `users`, `bookingservices`, chỉ trong cơ sở nhân viên.
- Đánh giá lấy từ `reviews` của các phòng thuộc cơ sở.
- Dịch vụ và giá dùng chung lấy từ `services`. Sửa giá ảnh hưởng các đăng ký mới; giá dịch vụ đã lưu trong đơn không thay đổi.
- Giao diện làm mới dữ liệu định kỳ 30 giây, có nút Làm mới.

## Lưu nghiệp vụ

`BookingOperations::ensureSchema()` tự tạo hai bảng InnoDB nếu chưa có, trước khi bắt đầu giao dịch:

- `staff_booking_operations`: người và thời điểm xác nhận, thanh toán, check-in, check-out, hủy; tên khách tại quầy và dấu đã tính bộ đếm.
- `staff_room_operations`: phòng chờ dọn, người và thời điểm cập nhật.

Nếu `rooms.CompletedBookingCount` chưa có, mã khởi tạo bổ sung cột INT UNSIGNED mặc định 0. Tài khoản kết nối CSDL cần quyền CREATE và ALTER cho lần khởi tạo đầu tiên.

Không thay ENUM của bảng đặt phòng hiện có. Đơn `Confirmed` kèm CheckedInAt được hiển thị “Đang ở”; có CheckedOutAt được hiển thị “Hoàn tất”. Các trang đặt phòng, lịch trống, hủy phòng và lịch sử khách sử dụng cùng thông tin này.

## Quy tắc máy chủ

- Mọi thay đổi dùng POST, token chống CSRF và kiểm tra lại nhân viên, WorkAddress.
- Khóa phòng và đơn trong giao dịch khi xử lý, kiểm tra lại trạng thái trước khi lưu.
- Chỉ xác nhận đơn Pending còn trong 1 giờ kể từ BookedAt.
- Chỉ check-in đơn Confirmed trong thời gian lưu trú và phòng đã sẵn sàng.
- Chỉ check-out khi đã check-in và thanh toán được nhân viên xác nhận.
- Tăng CompletedBookingCount đúng một lần sau check-out hợp lệ; phòng chuyển sang chờ dọn.
- Khách không tự hủy trực tuyến đơn đã check-in; đơn đã hoàn tất không thể hủy hoặc thay đổi thanh toán.
- Đặt phòng tại quầy yêu cầu email của tài khoản khách đã xác minh. Tổng tiền tính lại từ giá CSDL, không nhận tổng tiền do trình duyệt gửi. Kiểm tra trùng ngày và quy tắc 12:00 theo giờ Việt Nam.

Thông báo được tổng hợp từ đơn chờ xác nhận và khách đến/trả phòng; không tạo dữ liệu thông báo giả.
