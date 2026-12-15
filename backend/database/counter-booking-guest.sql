-- Counter bookings can store contact details without an online customer account.
ALTER TABLE bookings MODIFY COLUMN UserId INT NULL DEFAULT NULL;
