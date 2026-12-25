-- ==============================================================================
-- MINGU - HỆ THỐNG QUẢN LÝ DỊCH VỤ SINH VIÊN VKU
-- Database Schema for MariaDB 11.4 (InnoDB, utf8mb4_unicode_ci)
-- Exact 61 tables matching Section 2.6.2 & Tables 2.24 - 2.37 of the report.
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `mingu_v4_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `mingu_v4_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ==============================================================================
-- GROUP 1: TÀI KHOẢN VÀ DANH MỤC HỌC VỤ (7 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `faculty` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `advisor` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `class_room` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `faculty_id` INT UNSIGNED NOT NULL,
    `advisor_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    CONSTRAINT `fk_class_room_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty`(`id`),
    CONSTRAINT `fk_class_room_advisor` FOREIGN KEY (`advisor_id`) REFERENCES `advisor`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `account` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(150) NOT NULL,
    `avatar_url` VARCHAR(500) NULL,
    `date_of_birth` DATE NULL,
    `gender` VARCHAR(30) NULL,
    `citizen_id` VARCHAR(20) NULL UNIQUE,
    `phone_number` VARCHAR(20) NULL,
    `personal_email` VARCHAR(255) NULL,
    `vku_email` VARCHAR(255) NOT NULL UNIQUE,
    `permanent_address` VARCHAR(500) NULL,
    `current_address` VARCHAR(500) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    CONSTRAINT `chk_account_status` CHECK (`status` IN ('ACTIVE', 'LOCKED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student` (
    `id` INT UNSIGNED PRIMARY KEY,
    `class_room_id` INT UNSIGNED NOT NULL,
    `study_status` VARCHAR(30) NOT NULL DEFAULT 'STUDYING',
    CONSTRAINT `fk_student_account` FOREIGN KEY (`id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_student_class_room` FOREIGN KEY (`class_room_id`) REFERENCES `class_room`(`id`),
    CONSTRAINT `chk_student_study_status` CHECK (`study_status` IN ('STUDYING', 'DEFERRED', 'DROPPED', 'GRADUATED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `manager` (
    `id` INT UNSIGNED PRIMARY KEY,
    `managed_field` VARCHAR(30) NOT NULL,
    CONSTRAINT `fk_manager_account` FOREIGN KEY (`id`) REFERENCES `account`(`id`),
    CONSTRAINT `chk_manager_field` CHECK (`managed_field` IN ('PROCEDURE', 'EVENT', 'DORM', 'LIBRARY', 'MARKET', 'FINANCE'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `administrator` (
    `id` INT UNSIGNED PRIMARY KEY,
    CONSTRAINT `fk_administrator_account` FOREIGN KEY (`id`) REFERENCES `account`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 2: VIỆC CHUNG, BÁO CÁO VÀ THÔNG BÁO (3 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `task` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `manager_id` INT UNSIGNED NULL,
    `field` VARCHAR(30) NOT NULL,
    `task_type` VARCHAR(30) NOT NULL,
    `reference_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'OPEN',
    `claimed_at` DATETIME NULL,
    INDEX `idx_task_field_status` (`field`, `status`),
    INDEX `idx_task_ref` (`task_type`, `reference_id`),
    CONSTRAINT `fk_task_manager` FOREIGN KEY (`manager_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `chk_task_field` CHECK (`field` IN ('PROCEDURE', 'EVENT', 'DORM', 'LIBRARY', 'MARKET', 'FINANCE')),
    CONSTRAINT `chk_task_type` CHECK (`task_type` IN (
        'PROCEDURE_REQUEST', 'ATTENDANCE', 'DORM_REGISTRATION', 'RESIDENCE_CHANGE',
        'BORROW_SLIP', 'EBOOK_REQUEST', 'CONTRIBUTION', 'TOP_UP', 'WITHDRAWAL',
        'FUND_REQUEST', 'DISPUTE'
    )),
    CONSTRAINT `chk_task_status` CHECK (`status` IN ('OPEN', 'CLAIMED', 'DONE', 'CANCELLED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `report` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT UNSIGNED NOT NULL,
    `handler_id` INT UNSIGNED NULL,
    `title` VARCHAR(200) NOT NULL,
    `field` VARCHAR(30) NOT NULL,
    `description` TEXT NOT NULL,
    `attachment_file_url` VARCHAR(500) NULL,
    `attachment_link` VARCHAR(500) NULL,
    `reported_type` VARCHAR(30) NOT NULL,
    `reported_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_report_status_created` (`status`, `created_at`),
    INDEX `idx_report_target` (`reported_type`, `reported_id`),
    CONSTRAINT `fk_report_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_report_handler` FOREIGN KEY (`handler_id`) REFERENCES `administrator`(`id`),
    CONSTRAINT `chk_report_field` CHECK (`field` IN (
        'PROCEDURE', 'EVENT', 'DORM', 'LIBRARY', 'MARKET', 'FINANCE', 'COMMUNITY', 'ACCOUNT'
    )),
    CONSTRAINT `chk_report_type` CHECK (`reported_type` IN (
        'POST', 'COMMENT', 'EVENT_REVIEW', 'MATERIAL_REVIEW', 'PRODUCT_REVIEW',
        'PRODUCT', 'LIBRARY_MATERIAL', 'EVENT', 'PROCEDURE', 'ACCOUNT'
    )),
    CONSTRAINT `chk_report_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `recipient_id` INT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notification_recipient_created` (`recipient_id`, `created_at`),
    CONSTRAINT `fk_notification_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `account`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 3: TÀI CHÍNH (9 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `wallet` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL UNIQUE,
    `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `chk_wallet_balance` CHECK (`balance` >= 0),
    CONSTRAINT `fk_wallet_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `top_up_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `wallet_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `bill_image_url` VARCHAR(500) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `bank_transaction_code` VARCHAR(100) NOT NULL UNIQUE,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `reviewed_at` DATETIME NULL,
    `reject_reason` TEXT NULL,
    CONSTRAINT `chk_top_up_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_top_up_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED')),
    CONSTRAINT `fk_top_up_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet`(`id`),
    CONSTRAINT `fk_top_up_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `withdrawal_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `wallet_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `bank_name` VARCHAR(150) NOT NULL,
    `account_number` VARCHAR(50) NOT NULL,
    `account_holder` VARCHAR(150) NOT NULL,
    `qr_image_url` VARCHAR(500) NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `proof_image_url` VARCHAR(500) NULL,
    `reviewed_at` DATETIME NULL,
    `reject_reason` TEXT NULL,
    INDEX `idx_withdrawal_wallet_created` (`wallet_id`, `created_at`),
    CONSTRAINT `chk_withdrawal_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_withdrawal_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED')),
    CONSTRAINT `fk_withdrawal_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet`(`id`),
    CONSTRAINT `fk_withdrawal_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `dorm_room_id` INT UNSIGNED NULL,
    `invoice_type` VARCHAR(30) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'UNPAID',
    `due_date` DATE NOT NULL,
    INDEX `idx_invoice_student_status` (`student_id`, `invoice_type`, `status`),
    INDEX `idx_invoice_due` (`status`, `due_date`),
    CONSTRAINT `chk_invoice_type` CHECK (`invoice_type` IN ('LIBRARY_FINE', 'PROCEDURE_FEE', 'DORM_ROOM', 'UTILITY')),
    CONSTRAINT `chk_invoice_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_invoice_status` CHECK (`status` IN ('UNPAID', 'PAID', 'CANCELLED')),
    CONSTRAINT `chk_invoice_dorm_room` CHECK (
        (`invoice_type` = 'UTILITY' AND `dorm_room_id` IS NOT NULL)
        OR (`invoice_type` <> 'UTILITY' AND `dorm_room_id` IS NULL)
    ),
    CONSTRAINT `fk_invoice_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fund` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `chk_fund_balance` CHECK (`balance` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fund_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `fund_id` INT UNSIGNED NOT NULL,
    `creator_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `recipient_id` INT UNSIGNED NULL,
    `request_type` VARCHAR(30) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `evidence_image_url` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `reject_reason` TEXT NULL,
    `reviewed_at` DATETIME NULL,
    `confirmed_at` DATETIME NULL,
    CONSTRAINT `chk_fund_req_type` CHECK (`request_type` IN ('DEPOSIT', 'WITHDRAW', 'TRANSFER')),
    CONSTRAINT `chk_fund_req_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_fund_req_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED', 'CONFIRMED')),
    CONSTRAINT `chk_fund_req_reviewer_diff` CHECK (`reviewer_id` IS NULL OR `reviewer_id` <> `creator_id`),
    CONSTRAINT `fk_fund_req_fund` FOREIGN KEY (`fund_id`) REFERENCES `fund`(`id`),
    CONSTRAINT `fk_fund_req_creator` FOREIGN KEY (`creator_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `fk_fund_req_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `fk_fund_req_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fund_transaction` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `fund_id` INT UNSIGNED NOT NULL,
    `invoice_id` INT UNSIGNED NULL,
    `fund_request_id` INT UNSIGNED NULL,
    `transaction_type` VARCHAR(30) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_fund_tx_invoice_type` (`invoice_id`, `transaction_type`),
    UNIQUE KEY `uq_fund_tx_request_type` (`fund_request_id`, `transaction_type`),
    CONSTRAINT `chk_fund_tx_type` CHECK (`transaction_type` IN ('INCOME', 'EXPENSE')),
    CONSTRAINT `chk_fund_tx_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_fund_tx_source` CHECK (
        (`invoice_id` IS NOT NULL AND `fund_request_id` IS NULL)
        OR (`invoice_id` IS NULL AND `fund_request_id` IS NOT NULL)
    ),
    CONSTRAINT `fk_fund_tx_fund` FOREIGN KEY (`fund_id`) REFERENCES `fund`(`id`),
    CONSTRAINT `fk_fund_tx_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`),
    CONSTRAINT `fk_fund_tx_request` FOREIGN KEY (`fund_request_id`) REFERENCES `fund_request`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `escrow_hold` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `fund_request_id` INT UNSIGNED NULL UNIQUE,
    `order_item_id` INT UNSIGNED NULL UNIQUE,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'HELD',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `released_at` DATETIME NULL,
    INDEX `idx_escrow_status_created` (`status`, `created_at`),
    CONSTRAINT `chk_escrow_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_escrow_status` CHECK (`status` IN ('HELD', 'RELEASED', 'RETURNED')),
    CONSTRAINT `chk_escrow_source` CHECK (
        (`fund_request_id` IS NOT NULL AND `order_item_id` IS NULL)
        OR (`fund_request_id` IS NULL AND `order_item_id` IS NOT NULL)
    ),
    CONSTRAINT `fk_escrow_fund_req` FOREIGN KEY (`fund_request_id`) REFERENCES `fund_request`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wallet_transaction` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `wallet_id` INT UNSIGNED NOT NULL,
    `reversal_of_id` INT UNSIGNED NULL UNIQUE,
    `top_up_request_id` INT UNSIGNED NULL,
    `withdrawal_request_id` INT UNSIGNED NULL,
    `invoice_id` INT UNSIGNED NULL,
    `escrow_hold_id` INT UNSIGNED NULL,
    `transaction_type` VARCHAR(30) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_wallet_tx_topup_type` (`top_up_request_id`, `transaction_type`),
    UNIQUE KEY `uq_wallet_tx_withdraw_type` (`withdrawal_request_id`, `transaction_type`),
    UNIQUE KEY `uq_wallet_tx_invoice_type` (`invoice_id`, `transaction_type`),
    UNIQUE KEY `uq_wallet_tx_escrow_type` (`escrow_hold_id`, `transaction_type`),
    INDEX `idx_wallet_tx_wallet_created` (`wallet_id`, `created_at`),
    CONSTRAINT `chk_wallet_tx_type` CHECK (`transaction_type` IN (
        'TOP_UP', 'WITHDRAW', 'WITHDRAW_REFUND', 'INVOICE_PAYMENT', 'INVOICE_REFUND',
        'ORDER_HOLD', 'ORDER_PAYOUT', 'ORDER_REFUND', 'FUND_TRANSFER',
        'REVERSAL_CREDIT', 'REVERSAL_DEBIT'
    )),
    CONSTRAINT `chk_wallet_tx_amount` CHECK (`amount` > 0),
    CONSTRAINT `chk_wallet_tx_single_source` CHECK (
        (CASE WHEN `reversal_of_id` IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN `top_up_request_id` IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN `withdrawal_request_id` IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN `invoice_id` IS NOT NULL THEN 1 ELSE 0 END) +
        (CASE WHEN `escrow_hold_id` IS NOT NULL THEN 1 ELSE 0 END) = 1
    ),
    CONSTRAINT `fk_wallet_tx_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet`(`id`),
    CONSTRAINT `fk_wallet_tx_reversal` FOREIGN KEY (`reversal_of_id`) REFERENCES `wallet_transaction`(`id`),
    CONSTRAINT `fk_wallet_tx_topup` FOREIGN KEY (`top_up_request_id`) REFERENCES `top_up_request`(`id`),
    CONSTRAINT `fk_wallet_tx_withdraw` FOREIGN KEY (`withdrawal_request_id`) REFERENCES `withdrawal_request`(`id`),
    CONSTRAINT `fk_wallet_tx_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`),
    CONSTRAINT `fk_wallet_tx_escrow` FOREIGN KEY (`escrow_hold_id`) REFERENCES `escrow_hold`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 4: HỒ SƠ THỦ TỤC (2 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `procedure` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `publisher_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `procedure_type` VARCHAR(30) NOT NULL,
    `description` TEXT NOT NULL,
    `fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `fee_payment_deadline` INT UNSIGNED NULL,
    `form_file_url` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    CONSTRAINT `chk_procedure_fee` CHECK (`fee` >= 0),
    CONSTRAINT `chk_procedure_status` CHECK (`status` IN ('ACTIVE', 'STOPPED')),
    CONSTRAINT `fk_procedure_publisher` FOREIGN KEY (`publisher_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `procedure_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `procedure_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `processor_id` INT UNSIGNED NULL,
    `invoice_id` INT UNSIGNED NULL UNIQUE,
    `content` TEXT NOT NULL,
    `attachment_url` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `reject_reason` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_proc_req_status` CHECK (`status` IN ('PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED', 'CANCELLED')),
    CONSTRAINT `fk_proc_req_procedure` FOREIGN KEY (`procedure_id`) REFERENCES `procedure`(`id`),
    CONSTRAINT `fk_proc_req_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_proc_req_processor` FOREIGN KEY (`processor_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `fk_proc_req_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 5: SỰ KIỆN (4 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `event` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `organizer_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `event_type` VARCHAR(30) NOT NULL,
    `image_url` VARCHAR(500) NULL,
    `description` TEXT NOT NULL,
    `training_points` INT NOT NULL DEFAULT 0,
    `event_time` DATETIME NOT NULL,
    `location` VARCHAR(255) NULL,
    `max_participants` INT UNSIGNED NOT NULL,
    `registration_deadline` DATETIME NOT NULL,
    `format` VARCHAR(30) NOT NULL,
    `join_link` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'UPCOMING',
    CONSTRAINT `chk_event_type` CHECK (`event_type` IN (
        'SEMINAR', 'CONTEST', 'EXTRACURRICULAR', 'ARTS', 'SPORTS',
        'VOLUNTEER', 'ACADEMIC', 'CLUB', 'FESTIVAL', 'ORIENTATION'
    )),
    CONSTRAINT `chk_event_format` CHECK (`format` IN ('OFFLINE', 'ONLINE', 'HYBRID')),
    CONSTRAINT `chk_event_status` CHECK (`status` IN ('UPCOMING', 'ONGOING', 'ENDED', 'CANCELLED')),
    CONSTRAINT `chk_event_max_participants` CHECK (`max_participants` > 0),
    CONSTRAINT `chk_event_deadline` CHECK (`registration_deadline` <= `event_time`),
    CONSTRAINT `chk_event_location` CHECK (
        `format` = 'ONLINE' OR (`location` IS NOT NULL AND CHAR_LENGTH(TRIM(`location`)) > 0)
    ),
    CONSTRAINT `fk_event_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_registration` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'REGISTERED',
    UNIQUE KEY `uq_event_reg_pair` (`event_id`, `student_id`),
    CONSTRAINT `chk_event_reg_status` CHECK (`status` IN ('REGISTERED', 'CANCELLED')),
    CONSTRAINT `fk_event_reg_event` FOREIGN KEY (`event_id`) REFERENCES `event`(`id`),
    CONSTRAINT `fk_event_reg_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_registration_id` INT UNSIGNED NOT NULL UNIQUE,
    `reviewer_id` INT UNSIGNED NULL,
    `checkin_image_url` VARCHAR(500) NULL,
    `attendance_result` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `training_point_status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    CONSTRAINT `chk_attendance_result` CHECK (`attendance_result` IN ('PENDING', 'PRESENT', 'ABSENT')),
    CONSTRAINT `chk_attendance_tp_status` CHECK (`training_point_status` IN ('PENDING', 'RECORDED', 'REJECTED')),
    CONSTRAINT `fk_attendance_reg` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registration`(`id`),
    CONSTRAINT `fk_attendance_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_review` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    UNIQUE KEY `uq_event_review_pair` (`event_id`, `student_id`),
    CONSTRAINT `chk_event_review_rating` CHECK (`rating` BETWEEN 1 AND 5),
    CONSTRAINT `fk_event_review_event` FOREIGN KEY (`event_id`) REFERENCES `event`(`id`),
    CONSTRAINT `fk_event_review_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 6: THƯ VIỆN (10 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `library_material` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `cover_image_url` VARCHAR(500) NULL,
    `author` VARCHAR(200) NULL,
    `publisher` VARCHAR(200) NULL,
    `publication_year` SMALLINT UNSIGNED NULL,
    `isbn` VARCHAR(20) NULL,
    `category` VARCHAR(30) NOT NULL,
    `language` VARCHAR(30) NOT NULL,
    `description` TEXT NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'AVAILABLE',
    CONSTRAINT `chk_material_category` CHECK (`category` IN (
        'IT', 'AI', 'COMPUTER_ENGINEERING', 'ART_DESIGN', 'DIGITAL_ECONOMY',
        'FOREIGN_LANGUAGE', 'BASIC_SCIENCE', 'SOFT_SKILL', 'STARTUP',
        'PSYCHOLOGY', 'LITERATURE', 'LAW', 'REFERENCE', 'OTHER'
    )),
    CONSTRAINT `chk_material_language` CHECK (`language` IN (
        'VI', 'EN', 'JA', 'ZH', 'KO', 'FR', 'DE', 'RU', 'ES', 'IT', 'TH', 'OTHER'
    )),
    CONSTRAINT `chk_material_status` CHECK (`status` IN ('AVAILABLE', 'UNAVAILABLE'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `print_material` (
    `id` INT UNSIGNED PRIMARY KEY,
    `shelf_location` VARCHAR(100) NULL,
    `available_copies` INT UNSIGNED NOT NULL DEFAULT 0,
    `condition` VARCHAR(30) NOT NULL DEFAULT 'GOOD',
    CONSTRAINT `chk_print_condition` CHECK (`condition` IN ('GOOD', 'DAMAGED', 'LOST')),
    CONSTRAINT `fk_print_material_parent` FOREIGN KEY (`id`) REFERENCES `library_material`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `electronic_material` (
    `id` INT UNSIGNED PRIMARY KEY,
    `file_url` VARCHAR(500) NOT NULL,
    `access_type` VARCHAR(30) NOT NULL DEFAULT 'FREE',
    CONSTRAINT `chk_electronic_access_type` CHECK (`access_type` IN ('FREE', 'RESTRICTED')),
    CONSTRAINT `fk_electronic_material_parent` FOREIGN KEY (`id`) REFERENCES `library_material`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `material_review` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `material_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    UNIQUE KEY `uq_material_review_pair` (`material_id`, `student_id`),
    CONSTRAINT `chk_material_review_rating` CHECK (`rating` BETWEEN 1 AND 5),
    CONSTRAINT `fk_material_review_material` FOREIGN KEY (`material_id`) REFERENCES `library_material`(`id`),
    CONSTRAINT `fk_material_review_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `material_contribution` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `cover_image_url` VARCHAR(500) NULL,
    `file_url` VARCHAR(500) NOT NULL,
    `author` VARCHAR(200) NULL,
    `publisher` VARCHAR(200) NULL,
    `publication_year` SMALLINT UNSIGNED NULL,
    `isbn` VARCHAR(20) NULL,
    `category` VARCHAR(30) NOT NULL,
    `language` VARCHAR(30) NOT NULL,
    `description` TEXT NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    CONSTRAINT `chk_contrib_category` CHECK (`category` IN (
        'IT', 'AI', 'COMPUTER_ENGINEERING', 'ART_DESIGN', 'DIGITAL_ECONOMY',
        'FOREIGN_LANGUAGE', 'BASIC_SCIENCE', 'SOFT_SKILL', 'STARTUP',
        'PSYCHOLOGY', 'LITERATURE', 'LAW', 'REFERENCE', 'OTHER'
    )),
    CONSTRAINT `chk_contrib_language` CHECK (`language` IN (
        'VI', 'EN', 'JA', 'ZH', 'KO', 'FR', 'DE', 'RU', 'ES', 'IT', 'TH', 'OTHER'
    )),
    CONSTRAINT `chk_contrib_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED')),
    CONSTRAINT `fk_contrib_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_contrib_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `borrow_slip` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `approver_id` INT UNSIGNED NULL,
    `due_date` DATE NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_borrow_slip_status` CHECK (`status` IN ('PENDING', 'BORROWING', 'RETURNED', 'OVERDUE', 'CANCELLED')),
    CONSTRAINT `fk_borrow_slip_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_borrow_slip_approver` FOREIGN KEY (`approver_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `borrow_slip_item` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `borrow_slip_id` INT UNSIGNED NOT NULL,
    `print_material_id` INT UNSIGNED NOT NULL,
    CONSTRAINT `fk_borrow_item_slip` FOREIGN KEY (`borrow_slip_id`) REFERENCES `borrow_slip`(`id`),
    CONSTRAINT `fk_borrow_item_print` FOREIGN KEY (`print_material_id`) REFERENCES `print_material`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `return_slip` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `borrow_slip_id` INT UNSIGNED NOT NULL UNIQUE,
    `creator_id` INT UNSIGNED NOT NULL,
    `invoice_id` INT UNSIGNED NULL UNIQUE,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_return_slip_borrow` FOREIGN KEY (`borrow_slip_id`) REFERENCES `borrow_slip`(`id`),
    CONSTRAINT `fk_return_slip_creator` FOREIGN KEY (`creator_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `fk_return_slip_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `return_slip_item` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `return_slip_id` INT UNSIGNED NOT NULL,
    `borrow_slip_item_id` INT UNSIGNED NOT NULL UNIQUE,
    `condition` VARCHAR(30) NOT NULL,
    `penalty_reason` TEXT NULL,
    `penalty_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `chk_return_item_condition` CHECK (`condition` IN ('GOOD', 'DAMAGED', 'LOST')),
    CONSTRAINT `chk_return_item_penalty` CHECK (`penalty_amount` >= 0),
    CONSTRAINT `fk_return_item_slip` FOREIGN KEY (`return_slip_id`) REFERENCES `return_slip`(`id`),
    CONSTRAINT `fk_return_item_borrow_item` FOREIGN KEY (`borrow_slip_item_id`) REFERENCES `borrow_slip_item`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `electronic_borrow_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `electronic_material_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `reason` TEXT NOT NULL,
    `borrow_days` SMALLINT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `approved_at` DATETIME NULL,
    CONSTRAINT `chk_ebook_req_days` CHECK (`borrow_days` > 0),
    CONSTRAINT `chk_ebook_req_status` CHECK (`status` IN ('PENDING', 'BORROWING', 'RETURNED', 'REJECTED', 'EXPIRED')),
    CONSTRAINT `fk_ebook_req_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_ebook_req_material` FOREIGN KEY (`electronic_material_id`) REFERENCES `electronic_material`(`id`),
    CONSTRAINT `fk_ebook_req_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 7: KÝ TÚC XÁ (9 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `dorm_area` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    CONSTRAINT `chk_dorm_area_status` CHECK (`status` IN ('ACTIVE', 'MAINTENANCE', 'INACTIVE'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dorm_building` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `dorm_area_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    UNIQUE KEY `uq_dorm_building_area_name` (`dorm_area_id`, `name`),
    CONSTRAINT `chk_dorm_building_status` CHECK (`status` IN ('ACTIVE', 'MAINTENANCE', 'INACTIVE')),
    CONSTRAINT `fk_dorm_building_area` FOREIGN KEY (`dorm_area_id`) REFERENCES `dorm_area`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dorm_floor` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `dorm_building_id` INT UNSIGNED NOT NULL,
    `floor_number` SMALLINT NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    UNIQUE KEY `uq_dorm_floor_building_num` (`dorm_building_id`, `floor_number`),
    CONSTRAINT `chk_dorm_floor_status` CHECK (`status` IN ('ACTIVE', 'MAINTENANCE', 'INACTIVE')),
    CONSTRAINT `fk_dorm_floor_building` FOREIGN KEY (`dorm_building_id`) REFERENCES `dorm_building`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `room_price` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `capacity` TINYINT UNSIGNED NOT NULL,
    `standard` VARCHAR(30) NOT NULL,
    `has_air_conditioning` BOOLEAN NOT NULL,
    `monthly_price` DECIMAL(12,2) NOT NULL,
    UNIQUE KEY `uq_room_price_spec` (`capacity`, `standard`, `has_air_conditioning`),
    CONSTRAINT `chk_room_price_capacity` CHECK (`capacity` IN (4, 6, 8)),
    CONSTRAINT `chk_room_price_standard` CHECK (`standard` IN ('STANDARD', 'REPAINTED', 'NEW_AREA')),
    CONSTRAINT `chk_room_price_monthly` CHECK (`monthly_price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dorm_room` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `dorm_floor_id` INT UNSIGNED NOT NULL,
    `room_head_id` INT UNSIGNED NULL UNIQUE,
    `name` VARCHAR(50) NOT NULL,
    `capacity` TINYINT UNSIGNED NOT NULL,
    `gender` VARCHAR(30) NOT NULL,
    `has_air_conditioning` BOOLEAN NOT NULL,
    `standard` VARCHAR(30) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'AVAILABLE',
    `is_utilities_cut` BOOLEAN NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_dorm_room_floor_name` (`dorm_floor_id`, `name`),
    CONSTRAINT `chk_dorm_room_capacity` CHECK (`capacity` IN (4, 6, 8)),
    CONSTRAINT `chk_dorm_room_gender` CHECK (`gender` IN ('MALE', 'FEMALE')),
    CONSTRAINT `chk_dorm_room_standard` CHECK (`standard` IN ('STANDARD', 'REPAINTED', 'NEW_AREA')),
    CONSTRAINT `chk_dorm_room_status` CHECK (`status` IN ('AVAILABLE', 'FULL', 'MAINTENANCE', 'INACTIVE')),
    CONSTRAINT `fk_dorm_room_floor` FOREIGN KEY (`dorm_floor_id`) REFERENCES `dorm_floor`(`id`),
    CONSTRAINT `fk_dorm_room_head` FOREIGN KEY (`room_head_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_dorm_room_price` FOREIGN KEY (`capacity`, `standard`, `has_air_conditioning`)
        REFERENCES `room_price`(`capacity`, `standard`, `has_air_conditioning`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bed` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `dorm_room_id` INT UNSIGNED NOT NULL,
    `bed_type` VARCHAR(30) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'VACANT',
    CONSTRAINT `chk_bed_type` CHECK (`bed_type` IN ('SINGLE', 'LOWER', 'UPPER')),
    CONSTRAINT `chk_bed_status` CHECK (`status` IN ('VACANT', 'OCCUPIED', 'MAINTENANCE')),
    CONSTRAINT `fk_bed_room` FOREIGN KEY (`dorm_room_id`) REFERENCES `dorm_room`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `residence_registration` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL,
    `room_price_id` INT UNSIGNED NOT NULL,
    `reviewer_id` INT UNSIGNED NULL,
    `invoice_id` INT UNSIGNED NULL UNIQUE,
    `term` VARCHAR(50) NOT NULL,
    `month_count` TINYINT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `payment_due_date` DATE NULL,
    `review_note` TEXT NULL,
    `supplement_file_url` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_res_reg_months` CHECK (`month_count` > 0),
    CONSTRAINT `chk_res_reg_status` CHECK (`status` IN (
        'PENDING', 'NEED_SUPPLEMENT', 'AWAITING_PAYMENT', 'APPROVED', 'REJECTED', 'CANCELLED'
    )),
    CONSTRAINT `fk_res_reg_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`),
    CONSTRAINT `fk_res_reg_price` FOREIGN KEY (`room_price_id`) REFERENCES `room_price`(`id`),
    CONSTRAINT `fk_res_reg_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `manager`(`id`),
    CONSTRAINT `fk_res_reg_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `residence` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `registration_id` INT UNSIGNED NOT NULL UNIQUE,
    `bed_id` INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
    CONSTRAINT `chk_residence_dates` CHECK (`end_date` IS NULL OR `end_date` >= `start_date`),
    CONSTRAINT `chk_residence_status` CHECK (`status` IN ('ACTIVE', 'EXPIRING', 'ENDED')),
    CONSTRAINT `fk_residence_reg` FOREIGN KEY (`registration_id`) REFERENCES `residence_registration`(`id`),
    CONSTRAINT `fk_residence_bed` FOREIGN KEY (`bed_id`) REFERENCES `bed`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `residence_change_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `residence_id` INT UNSIGNED NOT NULL,
    `target_bed_id` INT UNSIGNED NULL,
    `invoice_id` INT UNSIGNED NULL UNIQUE,
    `change_type` VARCHAR(30) NOT NULL,
    `new_end_date` DATE NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    CONSTRAINT `chk_res_change_type` CHECK (`change_type` IN ('EXTEND', 'TRANSFER', 'TERMINATE')),
    CONSTRAINT `chk_res_change_status` CHECK (`status` IN ('PENDING', 'AWAITING_PAYMENT', 'APPROVED', 'REJECTED', 'CANCELLED')),
    CONSTRAINT `fk_res_change_residence` FOREIGN KEY (`residence_id`) REFERENCES `residence`(`id`),
    CONSTRAINT `fk_res_change_bed` FOREIGN KEY (`target_bed_id`) REFERENCES `bed`(`id`),
    CONSTRAINT `fk_res_change_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 8: CỘNG ĐỒNG VÀ TRÒ CHUYỆN (9 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `post` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `author_id` INT UNSIGNED NOT NULL,
    `post_type` VARCHAR(30) NOT NULL,
    `title` VARCHAR(200) NULL,
    `content` TEXT NOT NULL,
    `visibility` VARCHAR(30) NOT NULL DEFAULT 'PUBLIC',
    `status` VARCHAR(30) NOT NULL DEFAULT 'VISIBLE',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_post_visibility_status` (`visibility`, `status`, `created_at`),
    CONSTRAINT `chk_post_type` CHECK (`post_type` IN (
        'STUDY', 'JOB', 'DORM', 'RENTAL', 'LOST_FOUND', 'EXTRACURRICULAR', 'SHARING', 'OTHER'
    )),
    CONSTRAINT `chk_post_visibility` CHECK (`visibility` IN ('PUBLIC', 'FRIENDS')),
    CONSTRAINT `chk_post_status` CHECK (`status` IN ('VISIBLE', 'HIDDEN', 'DELETED')),
    CONSTRAINT `fk_post_author` FOREIGN KEY (`author_id`) REFERENCES `account`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `post_attachment` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT UNSIGNED NOT NULL,
    `file_type` VARCHAR(30) NOT NULL,
    `file_url` VARCHAR(500) NOT NULL,
    CONSTRAINT `chk_post_att_type` CHECK (`file_type` IN ('IMAGE', 'VIDEO')),
    CONSTRAINT `fk_post_att_post` FOREIGN KEY (`post_id`) REFERENCES `post`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `comment` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT UNSIGNED NOT NULL,
    `author_id` INT UNSIGNED NOT NULL,
    `parent_comment_id` INT UNSIGNED NULL,
    `mentioned_account_id` INT UNSIGNED NULL,
    `content` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_comment_id_post` (`id`, `post_id`),
    CONSTRAINT `fk_comment_post` FOREIGN KEY (`post_id`) REFERENCES `post`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comment_author` FOREIGN KEY (`author_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_comment_mentioned` FOREIGN KEY (`mentioned_account_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_comment_parent_same_post` FOREIGN KEY (`parent_comment_id`, `post_id`)
        REFERENCES `comment`(`id`, `post_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `post_like` (
    `account_id` INT UNSIGNED NOT NULL,
    `post_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`account_id`, `post_id`),
    CONSTRAINT `fk_post_like_account` FOREIGN KEY (`account_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_post_like_post` FOREIGN KEY (`post_id`) REFERENCES `post`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `post_save` (
    `account_id` INT UNSIGNED NOT NULL,
    `post_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`account_id`, `post_id`),
    CONSTRAINT `fk_post_save_account` FOREIGN KEY (`account_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_post_save_post` FOREIGN KEY (`post_id`) REFERENCES `post`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `friendship` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `requester_id` INT UNSIGNED NOT NULL,
    `receiver_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_friendship_pair` (`requester_id`, `receiver_id`),
    CONSTRAINT `chk_friendship_diff` CHECK (`requester_id` <> `receiver_id`),
    CONSTRAINT `chk_friendship_status` CHECK (`status` IN ('PENDING', 'ACCEPTED', 'CANCELLED')),
    CONSTRAINT `fk_friendship_requester` FOREIGN KEY (`requester_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_friendship_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `account`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversation` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_type` VARCHAR(30) NOT NULL,
    `name` VARCHAR(100) NULL,
    CONSTRAINT `chk_conversation_type` CHECK (`conversation_type` IN ('DIRECT', 'GROUP')),
    CONSTRAINT `chk_conversation_name` CHECK (
        (`conversation_type` = 'GROUP' AND `name` IS NOT NULL AND CHAR_LENGTH(TRIM(`name`)) > 0)
        OR (`conversation_type` = 'DIRECT' AND `name` IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversation_member` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_id` INT UNSIGNED NOT NULL,
    `account_id` INT UNSIGNED NOT NULL,
    `member_role` VARCHAR(30) NOT NULL DEFAULT 'MEMBER',
    UNIQUE KEY `uq_conv_member_pair` (`conversation_id`, `account_id`),
    CONSTRAINT `chk_conv_member_role` CHECK (`member_role` IN ('LEADER', 'MEMBER')),
    CONSTRAINT `fk_conv_member_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversation`(`id`),
    CONSTRAINT `fk_conv_member_account` FOREIGN KEY (`account_id`) REFERENCES `account`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_id` INT UNSIGNED NOT NULL,
    `sender_id` INT UNSIGNED NOT NULL,
    `reply_to_id` INT UNSIGNED NULL,
    `message_type` VARCHAR(30) NOT NULL DEFAULT 'TEXT',
    `content` TEXT NULL,
    `file_url` VARCHAR(500) NULL,
    `is_recalled` BOOLEAN NOT NULL DEFAULT 0,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_message_id_conv` (`id`, `conversation_id`),
    INDEX `idx_message_conv_sent` (`conversation_id`, `sent_at`),
    CONSTRAINT `chk_message_type` CHECK (`message_type` IN ('TEXT', 'IMAGE', 'FILE')),
    CONSTRAINT `fk_message_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversation`(`id`),
    CONSTRAINT `fk_message_sender` FOREIGN KEY (`sender_id`) REFERENCES `account`(`id`),
    CONSTRAINT `fk_message_reply_same_conv` FOREIGN KEY (`reply_to_id`, `conversation_id`)
        REFERENCES `message`(`id`, `conversation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- GROUP 9: MUA BÁN (8 tables)
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `product` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `seller_id` INT UNSIGNED NOT NULL,
    `category` VARCHAR(30) NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `image_url` VARCHAR(500) NULL,
    `description` TEXT NOT NULL,
    `condition` VARCHAR(30) NOT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `delivery_method` VARCHAR(30) NOT NULL,
    `pickup_address` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'IN_STOCK',
    UNIQUE KEY `uq_product_id_seller` (`id`, `seller_id`),
    CONSTRAINT `chk_product_category` CHECK (`category` IN (
        'ELECTRONICS', 'COMPONENT', 'BOOK', 'STUDY', 'HOUSEHOLD', 'FURNITURE',
        'FASHION', 'VEHICLE', 'ENTERTAINMENT', 'EVENT', 'PROP', 'SOUVENIR', 'OTHER'
    )),
    CONSTRAINT `chk_product_condition` CHECK (`condition` IN ('NEW', 'USED', 'DAMAGED')),
    CONSTRAINT `chk_product_price` CHECK (`price` >= 0),
    CONSTRAINT `chk_product_status` CHECK (`status` IN ('IN_STOCK', 'OUT_OF_STOCK', 'HIDDEN')),
    CONSTRAINT `fk_product_seller` FOREIGN KEY (`seller_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cart` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT `fk_cart_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cart_item` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `cart_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    UNIQUE KEY `uq_cart_item_pair` (`cart_id`, `product_id`),
    CONSTRAINT `chk_cart_item_qty` CHECK (`quantity` > 0),
    CONSTRAINT `fk_cart_item_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_item_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_order` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `buyer_id` INT UNSIGNED NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_purchase_order_total` CHECK (`total_amount` > 0),
    CONSTRAINT `fk_purchase_order_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_item` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `purchase_order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `seller_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `unit_price` DECIMAL(12,2) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `status_changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_order_item_order_product` (`purchase_order_id`, `product_id`),
    INDEX `idx_order_item_status_changed` (`status`, `status_changed_at`),
    CONSTRAINT `chk_order_item_qty` CHECK (`quantity` > 0),
    CONSTRAINT `chk_order_item_price` CHECK (`unit_price` >= 0),
    CONSTRAINT `chk_order_item_status` CHECK (`status` IN (
        'PENDING', 'CONFIRMED', 'SHIPPING', 'DELIVERED',
        'DISPUTED', 'RESOLVED', 'COMPLETED', 'CANCELLED'
    )),
    CONSTRAINT `fk_order_item_order` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_order`(`id`),
    CONSTRAINT `fk_order_item_product_seller` FOREIGN KEY (`product_id`, `seller_id`)
        REFERENCES `product`(`id`, `seller_id`),
    CONSTRAINT `fk_order_item_seller` FOREIGN KEY (`seller_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_cancel_request` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_item_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_cancel_req_status` CHECK (`status` IN ('PENDING', 'APPROVED', 'REJECTED', 'VOIDED')),
    CONSTRAINT `fk_cancel_req_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispute` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_item_id` INT UNSIGNED NOT NULL UNIQUE,
    `handler_id` INT UNSIGNED NULL,
    `reason` TEXT NOT NULL,
    `evidence_url` VARCHAR(500) NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'OPEN',
    `resolution` VARCHAR(30) NULL,
    `resolution_reason` TEXT NULL,
    `internal_note` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_dispute_status_created` (`status`, `created_at`),
    CONSTRAINT `chk_dispute_status` CHECK (`status` IN ('OPEN', 'RESOLVED')),
    CONSTRAINT `chk_dispute_resolution` CHECK (`resolution` IS NULL OR `resolution` IN ('REFUND_BUYER', 'PAY_SELLER')),
    CONSTRAINT `fk_dispute_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item`(`id`),
    CONSTRAINT `fk_dispute_handler` FOREIGN KEY (`handler_id`) REFERENCES `manager`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_review` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `order_item_id` INT UNSIGNED NOT NULL UNIQUE,
    `student_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `content` TEXT NOT NULL,
    CONSTRAINT `chk_product_review_rating` CHECK (`rating` BETWEEN 1 AND 5),
    CONSTRAINT `fk_product_review_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`id`),
    CONSTRAINT `fk_product_review_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item`(`id`),
    CONSTRAINT `fk_product_review_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- DEFERRED CROSS-GROUP FOREIGN KEYS
-- ==============================================================================

ALTER TABLE `invoice`
    ADD CONSTRAINT `fk_invoice_dorm_room` FOREIGN KEY (`dorm_room_id`) REFERENCES `dorm_room`(`id`);

ALTER TABLE `escrow_hold`
    ADD CONSTRAINT `fk_escrow_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_item`(`id`);

-- ==============================================================================
-- INTEGRITY TRIGGERS (without altering table columns)
-- ==============================================================================

DELIMITER $$

-- Enforce bidirectional uniqueness on friendship(requester_id, receiver_id) (Table 2.35)
CREATE TRIGGER `trg_friendship_bi`
BEFORE INSERT ON `friendship`
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM `friendship`
        WHERE `requester_id` = NEW.`receiver_id` AND `receiver_id` = NEW.`requester_id`
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Friendship pair already exists in reverse direction.';
    END IF;
END$$

CREATE TRIGGER `trg_friendship_bu`
BEFORE UPDATE ON `friendship`
FOR EACH ROW
BEGIN
    IF (NEW.`requester_id` <> OLD.`requester_id` OR NEW.`receiver_id` <> OLD.`receiver_id`) AND EXISTS (
        SELECT 1 FROM `friendship`
        WHERE `id` <> OLD.`id`
          AND `requester_id` = NEW.`receiver_id`
          AND `receiver_id` = NEW.`requester_id`
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Friendship pair already exists in reverse direction.';
    END IF;
END$$

-- Enforce append-only wallet_transaction (Section 2.1.1.3 & 2.1.2)
CREATE TRIGGER `trg_wallet_tx_bu`
BEFORE UPDATE ON `wallet_transaction`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'wallet_transaction is append-only; use a reversal entry instead.';
END$$

CREATE TRIGGER `trg_wallet_tx_bd`
BEFORE DELETE ON `wallet_transaction`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'wallet_transaction is append-only; rows cannot be deleted.';
END$$

DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
