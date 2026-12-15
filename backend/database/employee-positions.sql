-- Standardize employee access roles to the two supported positions.
-- Existing operational titles such as "Lễ tân" become the standard staff role.
UPDATE employees
SET Position = 'Nhân viên'
WHERE Position IS NULL OR Position NOT IN ('Nhân viên', 'Admin');

ALTER TABLE employees
    MODIFY COLUMN Position ENUM('Nhân viên', 'Admin') NOT NULL DEFAULT 'Nhân viên';
