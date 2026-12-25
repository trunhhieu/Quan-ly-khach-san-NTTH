<?php

require_once __DIR__ . '/BookingAvailability.php';
require_once __DIR__ . '/ServicePricing.php';
require_once __DIR__ . '/../Models/Employee.php';

class StaffHotelService
{
    public function __construct(private PDO $pdo, private int $employeeId)
    {
    }

    private function employee(bool $lock = false): array
    {
        $query = $this->pdo->prepare('SELECT * FROM employees WHERE Id = ?' . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$this->employeeId]);
        $employee = $query->fetch(PDO::FETCH_ASSOC);
        if (!$employee || !Employee::isActive($employee)) throw new DomainException('Phiên nhân viên không còn hợp lệ.', 401);
        if (trim((string) ($employee['WorkAddress'] ?? '')) === '') {
            throw new DomainException('Tài khoản chưa có WorkAddress. Vui lòng cập nhật cơ sở làm việc trong bảng employees.', 422);
        }
        return $employee;
    }

    private function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    }

    public function data(): array
    {
        $employee = $this->employee();
        $address = trim($employee['WorkAddress']);
        $query = $this->pdo->prepare("SELECT r.*, p.PricePerNight, p.DiscountPercent, COALESCE(o.CleaningRequired, 0) AS CleaningRequired,
            (SELECT i.ImagePath FROM roomimages i WHERE i.Address = r.Address AND i.RoomTier = r.RoomTier
                AND i.IsPrimary = 1 AND TRIM(i.ImagePath) <> ''
                ORDER BY i.SortOrder, i.Id LIMIT 1) AS PrimaryImage
            FROM rooms r LEFT JOIN roomprices p ON p.Address = r.Address AND p.RoomTier = r.RoomTier
            LEFT JOIN staff_room_operations o ON o.RoomId = r.Id
            ORDER BY r.Address, r.RoomNumber, r.Id");
        $query->execute();
        $rooms = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $discount = max(0, min(100, (float) ($row['DiscountPercent'] ?? 0)));
            $basePrice = $row['PricePerNight'] === null ? null : max(0, (float) $row['PricePerNight']);
            $bookingRate = $basePrice === null ? null : $basePrice * (1 - $discount / 100);
            $status = match ($row['Status']) { 'Maintenance' => 'maintenance', 'Inactive' => 'inactive', default => (int) $row['CleaningRequired'] ? 'cleaning' : 'available' };
            $rooms[(int) $row['Id']] = [
                'id' => (int) $row['Id'], 'number' => (string) $row['RoomNumber'], 'type' => $row['RoomType'],
                'tier' => trim((string) ($row['RoomTier'] ?? '')),
                'basePrice' => $basePrice, 'discountPercent' => $discount,
                'image' => trim((string) ($row['PrimaryImage'] ?? '')),
                'status' => $status, 'price' => $bookingRate === null ? null : round($bookingRate), 'bookingRate' => $bookingRate,
                'balcony' => (bool) ($row['HasBalcony'] ?? false), 'address' => (string) $row['Address'],
                'completedCount' => (int) ($row['CompletedBookingCount'] ?? 0),
            ];
        }
        $query = $this->pdo->prepare('SELECT b.*, r.RoomNumber, u.Username, u.DisplayName, o.GuestName,
            o.CheckedInAt, o.CheckedOutAt, o.PaymentConfirmedBy,
            UNIX_TIMESTAMP(DATE_ADD(b.BookedAt, INTERVAL 1 HOUR)) AS ExpiresAt
            FROM bookings b JOIN rooms r ON r.Id = b.RoomId LEFT JOIN users u ON u.Id = b.UserId
            LEFT JOIN staff_booking_operations o ON o.BookingId = b.Id
            ORDER BY b.BookedAt DESC, b.Id DESC');
        $query->execute();
        $bookings = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $status = $row['BookingStatus'];
            if ($status === 'Confirmed') $status = $row['CheckedOutAt'] ? 'Completed' : ($row['CheckedInAt'] ? 'InHouse' : 'Confirmed');
            $name = trim((string) ($row['GuestName'] ?? '')) ?: (trim((string) ($row['DisplayName'] ?? '')) ?: (string) ($row['Username'] ?? 'Khách hàng'));
            $bookings[] = [
                'id' => (int) $row['Id'], 'roomId' => (int) $row['RoomId'], 'room' => (string) $row['RoomNumber'],
                'name' => $name, 'email' => (string) ($row['ContactEmail'] ?? ''), 'phone' => (string) ($row['ContactPhone'] ?? ''),
                'in' => $row['CheckInDate'], 'out' => $row['CheckOutDate'], 'status' => $status,
                'paid' => $row['PaymentStatus'] === 'Paid', 'paymentConfirmed' => !empty($row['PaymentConfirmedBy']),
                'total' => (float) ($row['TotalAmount'] ?? 0), 'expires' => $status === 'Pending' ? (int) $row['ExpiresAt'] : null,
                'services' => [],
            ];
            $roomId = (int) $row['RoomId'];
            if (isset($rooms[$roomId])) {
                if ($status === 'InHouse') {
                    $rooms[$roomId]['status'] = 'occupied';
                } elseif (
                    $rooms[$roomId]['status'] === 'available'
                    && $row['CheckOutDate'] > $this->today()
                    && (
                        $status === 'Confirmed'
                        || ($status === 'Pending' && ($row['PaymentStatus'] === 'Paid' || (int) $row['ExpiresAt'] > time()))
                    )
                ) {
                    $rooms[$roomId]['status'] = 'reserved';
                }
            }
        }
        $query = $this->pdo->prepare('SELECT bs.BookingId, bs.ServiceName FROM bookingservices bs
            JOIN bookings b ON b.Id = bs.BookingId JOIN rooms r ON r.Id = b.RoomId ORDER BY bs.BookingId');
        $query->execute();
        $servicesByBooking = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $servicesByBooking[(int) $row['BookingId']][] = $row['ServiceName'];
        foreach ($bookings as &$booking) $booking['services'] = $servicesByBooking[$booking['id']] ?? [];
        unset($booking);
        $services = ServicePricing::forAddress($this->pdo, $address);
        $services = array_map(static fn($s) => ['id' => (int) $s['Id'], 'name' => $s['ServiceName'], 'price' => (float) $s['Price']], $services);
        $query = $this->pdo->prepare("SELECT v.RoomNumber, COALESCE(NULLIF(TRIM(u.DisplayName), ''), v.Username) AS DisplayName,
            v.Rating, v.Comment, v.CreatedAt
            FROM reviews v LEFT JOIN users u ON u.Username = v.Username
            ORDER BY v.CreatedAt DESC, v.Id DESC");
        $query->execute();
        $reviews = array_map(static fn($r) => [
            'room' => (string) $r['RoomNumber'], 'name' => $r['DisplayName'], 'rating' => max(1, min(5, (int) $r['Rating'])),
            'comment' => (string) $r['Comment'], 'date' => substr($r['CreatedAt'], 0, 10),
        ], $query->fetchAll(PDO::FETCH_ASSOC));
        $identity = Employee::publicIdentity($employee);
        $identity['workAddress'] = 'Tất cả cơ sở (5 chi nhánh)';
        return ['today' => $this->today(), 'minimumCheckIn' => BookingAvailability::earliestCheckIn(), 'serverNow' => (int) (microtime(true) * 1000),
            'employee' => $identity, 'rooms' => array_values($rooms), 'bookings' => $bookings,
            'services' => $services, 'reviews' => $reviews];
    }

    private function room(int $id, string $address): array
    {
        $query = $this->pdo->prepare('SELECT r.*, p.PricePerNight, p.DiscountPercent FROM rooms r
            LEFT JOIN roomprices p ON p.Address = r.Address AND p.RoomTier = r.RoomTier
            WHERE r.Id = ? FOR UPDATE');
        $query->execute([$id]);
        $room = $query->fetch(PDO::FETCH_ASSOC);
        if (!$room) throw new DomainException('Không tìm thấy phòng.', 404);
        return $room;
    }

    private function roomOperation(int $roomId): array
    {
        $query = $this->pdo->prepare('SELECT * FROM staff_room_operations WHERE RoomId = ? FOR UPDATE');
        $query->execute([$roomId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function setCleaning(int $roomId, bool $dirty): void
    {
        $query = $this->pdo->prepare('INSERT INTO staff_room_operations (RoomId, CleaningRequired, UpdatedBy, UpdatedAt)
            VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE CleaningRequired = VALUES(CleaningRequired), UpdatedBy = VALUES(UpdatedBy), UpdatedAt = NOW()');
        $query->execute([$roomId, (int) $dirty, $this->employeeId]);
    }

    private function operation(int $bookingId): array
    {
        $query = $this->pdo->prepare('INSERT IGNORE INTO staff_booking_operations (BookingId) VALUES (?)');
        $query->execute([$bookingId]);
        $query = $this->pdo->prepare('SELECT * FROM staff_booking_operations WHERE BookingId = ? FOR UPDATE');
        $query->execute([$bookingId]);
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    private function stamp(int $id, string $actor, string $time): void
    {
        // These identifiers are internal constants at call sites, never request input.
        $query = $this->pdo->prepare("UPDATE staff_booking_operations SET `$actor` = ?, `$time` = NOW() WHERE BookingId = ?");
        $query->execute([$this->employeeId, $id]);
    }

    public function mutate(string $action, int $id, array $input = [], ?callable $afterPayment = null): ?int
    {
        $allowed = ['confirm', 'reject', 'cancel', 'checkin', 'checkout', 'pay', 'clean', 'activate', 'create', 'service-price'];
        if (!in_array($action, $allowed, true)) throw new DomainException('Thao tác không được hỗ trợ.', 422);
        $payment = null;
        $this->pdo->beginTransaction();
        try {
            $employee = $this->employee(true);
            $address = trim($employee['WorkAddress']);
            if ($action === 'service-price') {
                $price = $input['price'] ?? null;
                if (!is_numeric($price) || !is_finite((float) $price) || (float) $price < 0 || (float) $price > 10000000) throw new DomainException('Giá dịch vụ không hợp lệ.', 422);
                $query = $this->pdo->prepare('SELECT Id FROM services WHERE Id = ? FOR UPDATE');
                $query->execute([$id]);
                if (!$query->fetchColumn()) throw new DomainException('Dịch vụ không còn tồn tại.', 404);
                $query = $this->pdo->prepare('INSERT INTO serviceprices (Address, ServiceId, Price)
                    VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE Price = VALUES(Price)');
                $query->execute([$address, $id, round((float) $price, 2)]);
                $this->pdo->commit();
                return null;
            }
            if ($action === 'create') {
                $newId = $this->create($input, $address);
                $this->pdo->commit();
                return $newId;
            }
            if (in_array($action, ['clean', 'activate'], true)) {
                $room = $this->room($id, $address);
                $occupied = $this->pdo->prepare("SELECT b.Id FROM bookings b JOIN staff_booking_operations o ON o.BookingId = b.Id
                    WHERE b.RoomId = ? AND b.BookingStatus = 'Confirmed' AND o.CheckedInAt IS NOT NULL AND o.CheckedOutAt IS NULL LIMIT 1 FOR UPDATE");
                $occupied->execute([$id]);
                if ($occupied->fetchColumn()) throw new DomainException('Phòng đang có khách, chưa thể mở phòng trống.', 409);
                if ($action === 'clean') $this->setCleaning($id, false);
                else {
                    $query = $this->pdo->prepare("UPDATE rooms SET Status = 'Available' WHERE Id = ?");
                    $query->execute([$id]);
                }
            } else {
                // Read the room id without a lock, then use the room-first lock order everywhere.
                $query = $this->pdo->prepare('SELECT RoomId FROM bookings WHERE Id = ?');
                $query->execute([$id]);
                $roomId = $query->fetchColumn();
                if ($roomId === false) throw new DomainException('Đơn không tồn tại hoặc đã hết thời gian giữ phòng.', 404);
                $room = $this->room((int) $roomId, $address);
                $query = $this->pdo->prepare('SELECT *, (BookedAt > DATE_SUB(NOW(), INTERVAL 1 HOUR)) AS HoldValid FROM bookings WHERE Id = ? AND RoomId = ? FOR UPDATE');
                $query->execute([$id, $roomId]);
                $booking = $query->fetch(PDO::FETCH_ASSOC);
                if (!$booking) throw new DomainException('Đơn đã hết hạn hoặc không còn tồn tại.', 409);
                $operation = $this->operation($id);
                $status = $booking['BookingStatus'];
                if ($operation['CheckedOutAt'] || $status === 'Cancelled') throw new DomainException('Đơn đã hoàn tất hoặc đã hủy.', 409);
                if ($action === 'confirm') {
                    if ($room['Status'] !== 'Available') throw new DomainException('Phòng đang bảo trì hoặc ngừng hoạt động.', 409);
                    if ($status !== 'Pending' || !$booking['HoldValid']) throw new DomainException('Đơn không còn chờ xác nhận hoặc đã hết 1 giờ giữ phòng.', 409);
                    $query = $this->pdo->prepare("UPDATE bookings SET BookingStatus = 'Confirmed' WHERE Id = ?");
                    $query->execute([$id]);
                    $this->stamp($id, 'ConfirmedBy', 'ConfirmedAt');
                } elseif (in_array($action, ['reject', 'cancel'], true)) {
                    if ($operation['CheckedInAt'] || ($action === 'reject' && $status !== 'Pending') || ($action === 'cancel' && $status !== 'Confirmed')) throw new DomainException('Trạng thái đơn không cho phép hủy hoặc từ chối.', 409);
                    $query = $this->pdo->prepare("UPDATE bookings SET BookingStatus = 'Cancelled' WHERE Id = ?");
                    $query->execute([$id]);
                    $this->stamp($id, 'CancelledBy', 'CancelledAt');
                } elseif ($action === 'pay') {
                    if ($status !== 'Confirmed') throw new DomainException('Cần xác nhận đặt phòng trước khi xác nhận thanh toán.', 409);
                    if ($operation['PaymentConfirmedBy']) throw new DomainException('Thanh toán đã được nhân viên xác nhận.', 409);
                    $query = $this->pdo->prepare("UPDATE bookings SET PaymentStatus = 'Paid' WHERE Id = ?");
                    $query->execute([$id]);
                    $this->stamp($id, 'PaymentConfirmedBy', 'PaymentConfirmedAt');
                    $payment = [(string) $booking['ContactEmail'], $id, (string) $room['RoomNumber'], (float) $booking['TotalAmount']];
                } elseif ($action === 'checkin') {
                    $cleaning = $this->roomOperation((int) $roomId);
                    if ($status !== 'Confirmed' || $operation['CheckedInAt'] || $booking['CheckInDate'] > $this->today() || $booking['CheckOutDate'] <= $this->today()
                        || $room['Status'] !== 'Available' || !empty($cleaning['CleaningRequired'])) throw new DomainException('Chưa đúng ngày nhận phòng, đơn đã nhận phòng hoặc phòng chưa sẵn sàng.', 409);
                    $query = $this->pdo->prepare("SELECT b.Id FROM bookings b JOIN staff_booking_operations o ON o.BookingId = b.Id
                        WHERE b.RoomId = ? AND b.Id <> ? AND b.BookingStatus = 'Confirmed' AND o.CheckedInAt IS NOT NULL AND o.CheckedOutAt IS NULL LIMIT 1 FOR UPDATE");
                    $query->execute([$roomId, $id]);
                    if ($query->fetchColumn()) throw new DomainException('Phòng vẫn đang có khách khác lưu trú.', 409);
                    $this->stamp($id, 'CheckedInBy', 'CheckedInAt');
                } elseif ($action === 'checkout') {
                    if ($status !== 'Confirmed' || !$operation['CheckedInAt'] || $booking['PaymentStatus'] !== 'Paid' || !$operation['PaymentConfirmedBy']) throw new DomainException('Cần check-in và xác nhận thanh toán trước khi check-out.', 409);
                    $this->stamp($id, 'CheckedOutBy', 'CheckedOutAt');
                    if (!$operation['CountedAt']) {
                        $query = $this->pdo->prepare('UPDATE rooms SET CompletedBookingCount = COALESCE(CompletedBookingCount, 0) + 1 WHERE Id = ?');
                        $query->execute([$roomId]);
                        $query = $this->pdo->prepare('UPDATE staff_booking_operations SET CountedAt = NOW() WHERE BookingId = ?');
                        $query->execute([$id]);
                    }
                    $this->setCleaning((int) $roomId, true);
                }
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
        if ($payment !== null && $afterPayment !== null) {
            $afterPayment(...$payment);
        }
        return null;
    }

    private function create(array $input, string $address): int
    {
        $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $phone = is_string($input['phone'] ?? null) ? trim($input['phone']) : '';
        $in = is_string($input['in'] ?? null) ? $input['in'] : '';
        $out = is_string($input['out'] ?? null) ? $input['out'] : '';
        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', str_replace("\0", '', $in), $tz);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', str_replace("\0", '', $out), $tz);
        if (!$roomId || !preg_match('/\A.{1,100}\z/us', $name) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($phone) > 32 || !preg_match('/\A\+?[0-9 ()\x2d.]{7,32}\z/', $phone)
            || !$start || !$end || $start->format('Y-m-d') !== $in || $end->format('Y-m-d') !== $out || $in < BookingAvailability::earliestCheckIn() || $end <= $start) throw new DomainException('Vui lòng kiểm tra tên, email, điện thoại và ngày lưu trú.', 422);
        $room = $this->room((int) $roomId, $address);
        $cleaning = $this->roomOperation((int) $roomId);
        if ($room['Status'] !== 'Available' || $room['PricePerNight'] === null || !empty($cleaning['CleaningRequired'])) throw new DomainException('Phòng chưa sẵn sàng hoặc chưa có giá.', 409);
        $query = $this->pdo->prepare('SELECT b.Id FROM bookings b WHERE b.RoomId = ? AND ' . BookingAvailability::ACTIVE_SQL . ' AND b.CheckInDate < ? AND b.CheckOutDate > ? LIMIT 1 FOR UPDATE');
        $query->execute([$roomId, $out, $in]);
        if ($query->fetchColumn()) throw new DomainException('Phòng đã có đơn trùng ngày. Vui lòng chọn phòng hoặc ngày khác.', 409);
        $requestedServices = $input['service_ids'] ?? [];
        if (!is_array($requestedServices) || !array_is_list($requestedServices) || count($requestedServices) > 100) {
            throw new DomainException('Danh sách dịch vụ không hợp lệ.', 422);
        }
        $serviceIds = [];
        foreach ($requestedServices as $requestedId) {
            if ((!is_int($requestedId) && !is_string($requestedId)) ||
                !($serviceId = filter_var($requestedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))) {
                throw new DomainException('Dịch vụ không hợp lệ.', 422);
            }
            $serviceIds[$serviceId] = $serviceId;
        }

        $services = [];
        $serviceTotal = 0;
        $nights = $start->diff($end)->days;
        if ($serviceIds) {
            $guestCount = filter_var($input['service_guests'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => $room['RoomType'] === 'Small' ? 2 : 4],
            ]);
            if (!$guestCount) {
                throw new DomainException('Số khách sử dụng dịch vụ vượt sức chứa phòng hoặc không hợp lệ.', 422);
            }
            $services = ServicePricing::forAddress($this->pdo, (string) $room['Address'], $serviceIds, true);
            if (count($services) !== count($serviceIds)) {
                throw new DomainException('Một dịch vụ không còn tồn tại. Vui lòng tải lại trang và chọn lại.', 422);
            }
            $serviceTotal = array_sum(array_column($services, 'Price')) * $guestCount * $nights;
        }

        $discount = max(0, min(100, (float) ($room['DiscountPercent'] ?? 0)));
        $roomTotal = max(0, (float) $room['PricePerNight']) * (1 - $discount / 100) * $nights;
        $total = round($roomTotal + $serviceTotal);
        if ($total <= 0 || $total >= 1000000000000) throw new DomainException('Tổng tiền không hợp lệ.', 422);
        $query = $this->pdo->prepare("INSERT INTO bookings (UserId, RoomId, ContactEmail, ContactPhone, CheckInDate, CheckOutDate, TotalAmount, BookingStatus, PaymentStatus, BookedAt) VALUES (NULL, ?, ?, ?, ?, ?, ?, 'Confirmed', 'Unpaid', NOW())");
        $query->execute([$roomId, $email, $phone, $in, $out, $total]);
        $id = (int) $this->pdo->lastInsertId();
        if ($services) {
            $addService = $this->pdo->prepare(
                'INSERT INTO bookingservices (BookingId, ServiceId, ServiceName, PricePerPersonPerNight, GuestCount) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($services as $service) {
                $addService->execute([$id, $service['Id'], $service['ServiceName'], $service['Price'], $guestCount]);
            }
        }
        $query = $this->pdo->prepare('INSERT INTO staff_booking_operations (BookingId, GuestName, CreatedBy, ConfirmedBy, ConfirmedAt) VALUES (?, ?, ?, ?, NOW())');
        $query->execute([$id, $name, $this->employeeId, $this->employeeId]);
        return $id;
    }
}
