-- Select the hotel's database in phpMyAdmin before importing this file.
-- Requires EVENT privilege; enabling the scheduler requires server administration privileges.
-- Keep event_scheduler=ON in the MySQL/MariaDB server configuration after restarts.
SET GLOBAL event_scheduler = ON;

DELIMITER $$
CREATE EVENT IF NOT EXISTS expire_pending_hotel_bookings
ON SCHEDULE EVERY 1 MINUTE
ON COMPLETION PRESERVE
ENABLE
DO
BEGIN
    DECLARE expiry_cutoff DATETIME;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET expiry_cutoff = DATE_SUB(NOW(), INTERVAL 1 HOUR);
    START TRANSACTION;

    -- Lock the exact set before deleting children. Confirmed bookings are never removed.
    UPDATE bookings SET BookingStatus = BookingStatus
    WHERE BookingStatus = 'Pending' AND BookedAt <= expiry_cutoff;

    DELETE bs FROM bookingservices bs
    INNER JOIN bookings b ON b.Id = bs.BookingId
    WHERE b.BookingStatus = 'Pending' AND b.BookedAt <= expiry_cutoff;

    DELETE FROM bookings
    WHERE BookingStatus = 'Pending' AND BookedAt <= expiry_cutoff;

    COMMIT;
END$$
DELIMITER ;
