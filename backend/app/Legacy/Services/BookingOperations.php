<?php

class BookingOperations
{
    private static array $ready = [];

    public static function ensureSchema(PDO $pdo): void
    {
        $key = spl_object_id($pdo);
        if (isset(self::$ready[$key])) return;
        if ($pdo->inTransaction()) throw new LogicException('Initialize operations outside a transaction.');
        $pdo->exec("CREATE TABLE IF NOT EXISTS staff_booking_operations (
            BookingId BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            GuestName VARCHAR(100) NULL,
            CreatedBy BIGINT UNSIGNED NULL,
            ConfirmedBy BIGINT UNSIGNED NULL,
            ConfirmedAt DATETIME NULL,
            CheckedInBy BIGINT UNSIGNED NULL,
            CheckedInAt DATETIME NULL,
            PaymentConfirmedBy BIGINT UNSIGNED NULL,
            PaymentConfirmedAt DATETIME NULL,
            CheckedOutBy BIGINT UNSIGNED NULL,
            CheckedOutAt DATETIME NULL,
            CountedAt DATETIME NULL,
            CancelledBy BIGINT UNSIGNED NULL,
            CancelledAt DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS staff_room_operations (
            RoomId BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            CleaningRequired TINYINT(1) NOT NULL DEFAULT 0,
            UpdatedBy BIGINT UNSIGNED NULL,
            UpdatedAt DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $columns = $pdo->query("SHOW COLUMNS FROM rooms LIKE 'CompletedBookingCount'");
        if (!$columns->fetch(PDO::FETCH_ASSOC)) {
            try {
                $pdo->exec('ALTER TABLE rooms ADD COLUMN CompletedBookingCount INT UNSIGNED NOT NULL DEFAULT 0');
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1060) throw $error;
            }
        }
        self::$ready[$key] = true;
    }
}
