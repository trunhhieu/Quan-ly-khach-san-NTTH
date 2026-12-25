<?php
require_once __DIR__ . '/BookingOperations.php';

class BookingCancellation
{
    public static function cancel(PDO $pdo, int $userId, int $bookingId): void
    {
        BookingOperations::ensureSchema($pdo);
        $query = $pdo->prepare('SELECT RoomId FROM bookings WHERE Id = ? AND UserId = ?');
        $query->execute([$bookingId, $userId]);
        $roomId = $query->fetchColumn();
        if ($roomId === false) {
            throw new DomainException('Không tìm thấy đơn đặt phòng hoặc đơn đã hết hạn.');
        }
        $pdo->beginTransaction();
        try {
            // Use the same room-first lock order as the booking flow.
            $query = $pdo->prepare('SELECT Id FROM rooms WHERE Id = ? FOR UPDATE');
            $query->execute([$roomId]);
            if ($query->fetchColumn() === false) {
                throw new DomainException('Không tìm thấy phòng của đơn đặt.');
            }
            $operations = $pdo->prepare('SELECT CheckedInAt FROM staff_booking_operations WHERE BookingId = ? FOR UPDATE');
            $operations->execute([$bookingId]);
            if ($operations->fetchColumn()) {
                throw new DomainException('Đơn đã nhận phòng không thể hủy trực tuyến. Vui lòng liên hệ nhân viên.');
            }
            $query = $pdo->prepare("UPDATE bookings SET BookingStatus = 'Cancelled'
                WHERE Id = ? AND UserId = ? AND RoomId = ? AND BookingStatus IN ('Pending', 'Confirmed') AND PaymentStatus <> 'Paid'");
            $query->execute([$bookingId, $userId, $roomId]);
            if ($query->rowCount() !== 1) {
                throw new DomainException('Đơn đã thanh toán, đã bị hủy hoặc không còn có thể hủy trực tuyến.');
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
