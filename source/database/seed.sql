-- ==============================================================================
-- MINGU - HỆ THỐNG QUẢN LÝ DỊCH VỤ SINH VIÊN VKU
-- Seed data matching Table 2.33 (18 room prices) & Table 3.5 (sample dataset)
-- Run AFTER schema.sql
-- ==============================================================================

USE `mingu_v4_db`;
SET NAMES utf8mb4;

-- 1. School Fund (single row)
INSERT INTO `fund` (`id`, `balance`) VALUES (1, 10000000.00)
ON DUPLICATE KEY UPDATE `id` = `id`;

-- 2. Dormitory Room Prices (18 rows - exact Table 2.33, VND/person/month)
INSERT INTO `room_price` (`capacity`, `standard`, `has_air_conditioning`, `monthly_price`) VALUES
(8, 'STANDARD',  0, 100000.00),
(8, 'REPAINTED', 0, 125000.00),
(8, 'NEW_AREA',  0, 112500.00),
(6, 'STANDARD',  0, 135000.00),
(6, 'REPAINTED', 0, 170000.00),
(6, 'NEW_AREA',  0, 150000.00),
(4, 'STANDARD',  0, 200000.00),
(4, 'REPAINTED', 0, 250000.00),
(4, 'NEW_AREA',  0, 225000.00),
(8, 'STANDARD',  1, 212500.00),
(8, 'REPAINTED', 1, 237500.00),
(8, 'NEW_AREA',  1, 250000.00),
(6, 'STANDARD',  1, 285000.00),
(6, 'REPAINTED', 1, 320000.00),
(6, 'NEW_AREA',  1, 335000.00),
(4, 'STANDARD',  1, 425000.00),
(4, 'REPAINTED', 1, 475000.00),
(4, 'NEW_AREA',  1, 500000.00)
ON DUPLICATE KEY UPDATE `monthly_price` = VALUES(`monthly_price`);

-- 3. Academic Catalog (Faculties, Advisors, Classrooms - Table 3.5)
INSERT INTO `faculty` (`id`, `name`) VALUES
(1, 'Công nghệ thông tin'),
(2, 'Khoa học máy tính'),
(3, 'Kỹ thuật máy tính và Điện tử'),
(4, 'Kinh tế số và Thương mại điện tử')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `advisor` (`id`, `full_name`) VALUES
(1, 'TS. Nguyễn Đức Hiển'),
(2, 'ThS. Trần Văn Hùng'),
(3, 'TS. Lê Thị Mai')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

INSERT INTO `class_room` (`id`, `faculty_id`, `advisor_id`, `name`) VALUES
(1, 1, 1, 'CNTT22A'),
(2, 1, 2, 'CNTT22B'),
(3, 2, 3, 'KHMT23A'),
(4, 4, 2, 'KTS23A')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 4. Dormitory Structure (Table 3.5: Khu A -> Tòa A1 -> tầng 2 -> phòng A1-204, giường B1..B4)
INSERT INTO `dorm_area` (`id`, `name`, `status`) VALUES
(1, 'Khu A', 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `dorm_building` (`id`, `dorm_area_id`, `name`, `status`) VALUES
(1, 1, 'Tòa A1', 'ACTIVE')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `dorm_floor` (`id`, `dorm_building_id`, `floor_number`, `status`) VALUES
(1, 1, 2, 'ACTIVE')
ON DUPLICATE KEY UPDATE `floor_number` = VALUES(`floor_number`);

INSERT INTO `dorm_room` (`id`, `dorm_floor_id`, `room_head_id`, `name`, `capacity`, `gender`, `has_air_conditioning`, `standard`, `status`, `is_utilities_cut`) VALUES
(1, 1, NULL, 'A1-204', 4, 'MALE', 0, 'STANDARD', 'AVAILABLE', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `bed` (`id`, `dorm_room_id`, `bed_type`, `status`) VALUES
(1, 1, 'LOWER', 'VACANT'),
(2, 1, 'UPPER', 'VACANT'),
(3, 1, 'LOWER', 'VACANT'),
(4, 1, 'UPPER', 'VACANT')
ON DUPLICATE KEY UPDATE `bed_type` = VALUES(`bed_type`);

-- 5. Sample Accounts (Table 3.5)
-- Default demo password for ALL seeded test accounts: Mingu@2026
-- (Replace/rotate immediately in production)
-- Hash generated with PHP password_hash('Mingu@2026', PASSWORD_DEFAULT)
SET @DEMO_HASH = '$2y$10$REPLACE_BY_INSTALLER';

-- Run database/seed_accounts.php to create sample accounts using PHP password_hash().
