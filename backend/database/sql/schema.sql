-- NTTH Hotel - Full Database Schema & Sample Data
-- Compatible with MySQL 8.0+ / MariaDB 10.6+ / TiDB Cloud Serverless (utf8mb4)
-- Generated from application models, controllers, legacy services, and SQL patches.

SET NAMES utf8mb4;

-- ============================================================
-- 1. Core tables
-- ============================================================

CREATE TABLE IF NOT EXISTS branches (
    Address VARCHAR(255) NOT NULL PRIMARY KEY,
    BranchName VARCHAR(150) NULL,
    Phone VARCHAR(32) NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE,
    DisplayName VARCHAR(100) NULL,
    Email VARCHAR(255) NOT NULL UNIQUE,
    Phone VARCHAR(32) NULL,
    AvatarPath VARCHAR(255) NULL,
    PasswordHash VARCHAR(255) NOT NULL,
    EmailVerified TINYINT(1) NOT NULL DEFAULT 0,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS emailverifications (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    UserId INT NOT NULL,
    OTP VARCHAR(16) NOT NULL,
    ExpiresAt DATETIME NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_emailverifications_user (UserId),
    CONSTRAINT fk_emailverifications_user FOREIGN KEY (UserId) REFERENCES users (Id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    EmployeeCode VARCHAR(20) NOT NULL UNIQUE,
    Username VARCHAR(50) NOT NULL UNIQUE,
    FullName VARCHAR(150) NULL,
    Email VARCHAR(254) NULL,
    Phone VARCHAR(32) NULL,
    Position ENUM('Nhân viên', 'Admin') NOT NULL DEFAULT 'Nhân viên',
    WorkAddress VARCHAR(255) NULL,
    Status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    PasswordHash VARCHAR(255) NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_employees_branch FOREIGN KEY (WorkAddress) REFERENCES branches (Address) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rooms (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    RoomNumber VARCHAR(20) NOT NULL UNIQUE,
    RoomType ENUM('Small', 'Large') NOT NULL DEFAULT 'Small',
    RoomTier ENUM('Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng') NULL DEFAULT NULL,
    Address VARCHAR(255) NOT NULL,
    Location VARCHAR(100) NULL,
    HasBalcony TINYINT(1) NOT NULL DEFAULT 0,
    Status ENUM('Available', 'Maintenance', 'Inactive') NOT NULL DEFAULT 'Available',
    CompletedBookingCount INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_rooms_address_tier (Address, RoomTier),
    CONSTRAINT fk_rooms_branch FOREIGN KEY (Address) REFERENCES branches (Address) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roomprices (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Address VARCHAR(255) NOT NULL,
    RoomTier ENUM('Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng') NOT NULL,
    PricePerNight DECIMAL(12,2) NOT NULL DEFAULT 0,
    DiscountPercent DECIMAL(5,2) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_roomprices_address_tier (Address, RoomTier),
    CONSTRAINT fk_roomprices_branch FOREIGN KEY (Address) REFERENCES branches (Address) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roomimages (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Address VARCHAR(255) NOT NULL,
    RoomTier ENUM('Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng') NOT NULL,
    ImagePath VARCHAR(255) NOT NULL,
    IsPrimary TINYINT(1) NOT NULL DEFAULT 0,
    SortOrder INT NOT NULL DEFAULT 0,
    INDEX idx_roomimages_address_tier (Address, RoomTier),
    CONSTRAINT fk_roomimages_branch FOREIGN KEY (Address) REFERENCES branches (Address) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ServiceName VARCHAR(100) NOT NULL UNIQUE,
    Description VARCHAR(255) NULL,
    Price DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS serviceprices (
    Address VARCHAR(255) NOT NULL,
    ServiceId INT NOT NULL,
    Price DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (Address, ServiceId),
    CONSTRAINT fk_serviceprices_branch FOREIGN KEY (Address) REFERENCES branches (Address) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_serviceprices_service FOREIGN KEY (ServiceId) REFERENCES services (Id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    UserId INT NULL DEFAULT NULL,
    ContactName VARCHAR(150) NULL,
    RoomId INT NOT NULL,
    ContactEmail VARCHAR(254) NULL,
    ContactPhone VARCHAR(32) NULL,
    CheckInDate DATE NOT NULL,
    CheckOutDate DATE NOT NULL,
    TotalAmount DECIMAL(12,2) NOT NULL DEFAULT 0,
    BookingStatus ENUM('Pending', 'Confirmed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    PaymentStatus ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    BookedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bookings_room_dates (RoomId, CheckInDate, CheckOutDate),
    INDEX idx_bookings_user (UserId),
    CONSTRAINT fk_bookings_user FOREIGN KEY (UserId) REFERENCES users (Id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_room FOREIGN KEY (RoomId) REFERENCES rooms (Id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookingservices (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    BookingId INT NOT NULL,
    ServiceId INT NOT NULL,
    ServiceName VARCHAR(100) NOT NULL,
    PricePerPersonPerNight DECIMAL(12,2) NOT NULL,
    GuestCount INT NOT NULL DEFAULT 1,
    UNIQUE KEY uq_bookingservices_pair (BookingId, ServiceId),
    CONSTRAINT fk_bookingservices_booking FOREIGN KEY (BookingId) REFERENCES bookings (Id) ON DELETE CASCADE,
    CONSTRAINT fk_bookingservices_service FOREIGN KEY (ServiceId) REFERENCES services (Id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
    Id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    RoomNumber VARCHAR(20) NOT NULL,
    Address VARCHAR(255) NULL,
    Username VARCHAR(50) NOT NULL,
    Rating TINYINT NOT NULL,
    Comment TEXT NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_room (RoomNumber)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS banners (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    image VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. Operations & review link tables
-- ============================================================

CREATE TABLE IF NOT EXISTS staff_booking_operations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_room_operations (
    RoomId BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    CleaningRequired TINYINT(1) NOT NULL DEFAULT 0,
    UpdatedBy BIGINT UNSIGNED NULL,
    UpdatedAt DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_review_links (
    BookingId BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    ReviewId BIGINT UNSIGNED NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. Sample seed data
-- Demo accounts:
--   Admin:    admin / Admin@123
--   Staff HN: staff_hn / Staff@123
--   Staff DN: staff_dn / Staff@123
--   Customer: khachhang / Khach@123
-- ============================================================

INSERT IGNORE INTO branches (Address, BranchName, Phone) VALUES
('55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'NTTH Hotel Hà Nội', '02438691234'),
('120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'NTTH Resort Đà Nẵng', '02363912345'),
('88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'NTTH Grand Sài Gòn', '02838221234');

INSERT IGNORE INTO users (Id, Username, DisplayName, Email, Phone, AvatarPath, PasswordHash, EmailVerified) VALUES
(1, 'khachhang', 'Nguyễn Minh Anh', 'khachhang@ntth.local', '0912345678', 'assets/images/userimange/avata.jpg', '$2y$10$rJoI64k8YH17iSSvXyTUiOdmMhhhRdexdrzZXoEfBWPVh5/P5BNJO', 1);

INSERT IGNORE INTO employees (Id, EmployeeCode, Username, FullName, Email, Phone, Position, WorkAddress, Status, PasswordHash) VALUES
(1, 'NV001', 'admin', 'Quản trị viên NTTH', 'admin@ntth.local', '0901000001', 'Admin', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Active', '$2y$10$hUv1AJQV166FoyRg8yNhK.yA7eh.U3m9ssr0w51fnAVdqQ2eQWjse'),
(2, 'NV002', 'staff_hn', 'Trần Thị Lễ Tân', 'staff.hn@ntth.local', '0901000002', 'Nhân viên', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Active', '$2y$10$dTVPrY/MEM.Pij/XIerDPONP7JnmhryI449Z/pY3/xl6HKvezbWhu'),
(3, 'NV003', 'staff_dn', 'Lê Văn Điều Phối', 'staff.dn@ntth.local', '0901000003', 'Nhân viên', '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Active', '$2y$10$dTVPrY/MEM.Pij/XIerDPONP7JnmhryI449Z/pY3/xl6HKvezbWhu');

INSERT IGNORE INTO rooms (Id, RoomNumber, RoomType, RoomTier, Address, Location, HasBalcony, Status, CompletedBookingCount) VALUES
(1, '201', 'Small', 'Tiêu chuẩn', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Tầng 2 - Cánh A', 0, 'Available', 12),
(2, '202', 'Large', 'Tiêu chuẩn', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Tầng 2 - Cánh A', 1, 'Available', 8),
(3, '301', 'Large', 'Cao cấp', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Tầng 3 - Hướng phố', 1, 'Available', 25),
(4, '401', 'Large', 'Sang trọng', '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Tầng 4 - Hướng biển', 1, 'Available', 19),
(5, '501', 'Large', 'Thượng hạng', '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Tầng 5 - Penthouse', 1, 'Available', 7),
(6, '302', 'Small', 'Cao cấp', '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'Tầng 3 - Trung tâm', 1, 'Available', 15);

INSERT IGNORE INTO roomprices (Address, RoomTier, PricePerNight, DiscountPercent) VALUES
('55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Tiêu chuẩn', 650000.00, 10.00),
('55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Cao cấp', 1100000.00, 15.00),
('120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Sang trọng', 1850000.00, 10.00),
('120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Thượng hạng', 3200000.00, 0.00),
('88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'Cao cấp', 1350000.00, 5.00);

INSERT INTO roomimages (Id, Address, RoomTier, ImagePath, IsPrimary, SortOrder) VALUES
(1, '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Tiêu chuẩn', 'assets/images/roomimage/301/room301-2.jpg', 1, 1),
(2, '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Cao cấp', 'assets/images/roomimage/301/room301-1.jpg', 1, 1),
(3, '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Cao cấp', 'assets/images/roomimage/301/room301-3.jpg', 0, 2),
(4, '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'Cao cấp', 'assets/images/roomimage/301/room301-4.jpg', 0, 3),
(5, '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Sang trọng', 'assets/images/roomimage/301/room301-5.jpg', 1, 1),
(6, '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'Thượng hạng', 'assets/images/roomimage/301/room301-6.jpg', 1, 1),
(7, '88 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'Cao cấp', 'assets/images/roomimage/301/room301-7.jpg', 1, 1)
ON DUPLICATE KEY UPDATE ImagePath = VALUES(ImagePath);

INSERT IGNORE INTO services (Id, ServiceName, Description, Price) VALUES
(1, 'Bữa sáng Buffet', 'Buffet sáng Á - Âu từ 06:30 đến 10:00', 120000.00),
(2, 'Đưa đón sân bay', 'Xe riêng 4-7 chỗ đón tiễn tận nơi', 250000.00),
(3, 'Spa & Massage', 'Liệu trình thư giãn 60 phút', 350000.00),
(4, 'Giặt ủi cao cấp', 'Giặt hấp và ủi nhanh trong ngày', 80000.00);

INSERT INTO serviceprices (Address, ServiceId, Price)
SELECT b.Address, s.Id, s.Price
FROM branches b CROSS JOIN services s
WHERE NOT EXISTS (SELECT 1 FROM serviceprices p WHERE p.Address = b.Address AND p.ServiceId = s.Id);

INSERT INTO banners (id, image, link, sort_order, is_active) VALUES
(1, 'assets/images/banner/banner1.jpg', 'rooms.html', 1, 1),
(2, 'assets/images/banner/banner2.jpg', 'services.html', 2, 1),
(3, 'assets/images/banner/banner3.jpg', 'rooms.html', 3, 1)
ON DUPLICATE KEY UPDATE image = VALUES(image);

INSERT IGNORE INTO reviews (Id, RoomNumber, Address, Username, Rating, Comment, CreatedAt) VALUES
(1, '301', '55 Giải Phóng, Hai Bà Trưng, Hà Nội', 'khachhang', 5, 'Phòng sạch đẹp, view thoáng, nhân viên hỗ trợ rất nhiệt tình.', NOW()),
(2, '401', '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 'khachhang', 5, 'Gần biển, bữa sáng ngon, đáng giá tiền.', NOW());
