SET NAMES utf8mb4;

ALTER TABLE rooms
    ADD COLUMN RoomTier ENUM('Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng')
    CHARACTER SET utf8mb4 NULL DEFAULT NULL;

-- The first character of RoomNumber is the floor number.
UPDATE rooms
SET RoomTier = CASE LEFT(RoomNumber, 1)
    WHEN '2' THEN 'Tiêu chuẩn'
    WHEN '3' THEN 'Cao cấp'
END
WHERE LEFT(RoomNumber, 1) IN ('2', '3');
