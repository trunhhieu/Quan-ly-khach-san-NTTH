-- Store the entered guest name on admin-created bookings.
ALTER TABLE bookings
    ADD COLUMN ContactName VARCHAR(150) NULL AFTER UserId;