<?php
require_once __DIR__ . '/BookingOperations.php';

class BookingAvailability
{
    // Use the database clock for the same expiry boundary in every query.
    public const ACTIVE_SQL = "((b.BookingStatus = 'Confirmed' AND NOT EXISTS
        (SELECT 1 FROM staff_booking_operations active_ops WHERE active_ops.BookingId = b.Id AND active_ops.CheckedOutAt IS NOT NULL)) OR
        (b.BookingStatus = 'Pending' AND b.BookedAt > DATE_SUB(NOW(), INTERVAL 1 HOUR)))";

    public static function expirePending(PDO $pdo): int
    {
        BookingOperations::ensureSchema($pdo);
        if ($pdo->inTransaction()) {
            throw new LogicException('Expire reservations before starting a booking transaction.');
        }
        $pdo->beginTransaction();
        try {
            // Lock parents so staff confirmation cannot race with deleting their services.
            $query = $pdo->query("SELECT Id FROM bookings
                WHERE BookingStatus = 'Pending' AND BookedAt <= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY Id FOR UPDATE");
            $ids = $query->fetchAll(PDO::FETCH_COLUMN);
            if (!$ids) {
                $pdo->commit();
                return 0;
            }
            foreach (array_chunk($ids, 200) as $batch) {
                $placeholders = implode(',', array_fill(0, count($batch), '?'));
                $children = $pdo->prepare("DELETE FROM bookingservices WHERE BookingId IN ($placeholders)");
                $children->execute($batch);
                $operations = $pdo->prepare("DELETE FROM staff_booking_operations WHERE BookingId IN ($placeholders)");
                $operations->execute($batch);
                $parents = $pdo->prepare("DELETE FROM bookings WHERE Id IN ($placeholders)");
                $parents->execute($batch);
            }
            $pdo->commit();
            return count($ids);
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function earliestCheckIn(?DateTimeImmutable $now = null): string
    {
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
        return ((int) $now->format('H') >= 12 ? $now->modify('+1 day') : $now)->format('Y-m-d');
    }

    public static function calendarData(PDO $pdo, int|array $roomId): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $roomIds = (array) $roomId;
        $roomRanges = array_fill_keys($roomIds, []);
        $calendar = ['serverNow' => $now->getTimestamp() * 1000, 'ranges' => []];
        if (!$roomIds) {
            return $calendar + ['rooms' => []];
        }
        $placeholders = implode(',', array_fill(0, count($roomIds), '?'));
        $query = $pdo->prepare("SELECT b.RoomId, b.CheckInDate AS `start`, b.CheckOutDate AS `end`,
            CASE WHEN b.BookingStatus = 'Pending' THEN UNIX_TIMESTAMP(DATE_ADD(b.BookedAt, INTERVAL 1 HOUR)) ELSE NULL END AS expires
            FROM bookings b WHERE b.RoomId IN ($placeholders) AND " . self::ACTIVE_SQL . ' AND b.CheckOutDate > ? ORDER BY b.CheckInDate');
        $query->execute([...$roomIds, $now->format('Y-m-d')]);
        while ($range = $query->fetch(PDO::FETCH_ASSOC)) {
            $id = $range['RoomId'];
            unset($range['RoomId']);
            $roomRanges[$id][] = $range;
        }
        if (is_array($roomId)) {
            return $calendar + ['rooms' => array_values($roomRanges)];
        }
        $calendar['ranges'] = $roomRanges[$roomId];
        return $calendar;
    }

    public static function hasConflict(PDO $pdo, int $roomId, string $checkIn, string $checkOut, bool $lock = false): bool
    {
        if ($checkIn < self::earliestCheckIn()) return true;
        $query = $pdo->prepare('SELECT b.Id FROM bookings b WHERE b.RoomId = ? AND '
            . self::ACTIVE_SQL . ' AND b.CheckInDate < ? AND b.CheckOutDate > ? LIMIT 1'
            . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$roomId, $checkOut, $checkIn]);
        return $query->fetchColumn() !== false;
    }
}
