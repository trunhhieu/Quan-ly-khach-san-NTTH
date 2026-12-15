CREATE TABLE IF NOT EXISTS serviceprices (
    Address VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    ServiceId INT NOT NULL,
    Price DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (Address, ServiceId),
    CONSTRAINT fk_serviceprices_branch FOREIGN KEY (Address) REFERENCES branches (Address) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_serviceprices_service FOREIGN KEY (ServiceId) REFERENCES services (Id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO serviceprices (Address, ServiceId, Price)
SELECT b.Address, s.Id, s.Price
FROM branches b CROSS JOIN services s
WHERE NOT EXISTS (SELECT 1 FROM serviceprices p WHERE p.Address = b.Address AND p.ServiceId = s.Id);
