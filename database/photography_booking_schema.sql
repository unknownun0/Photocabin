-- ============================================================
-- Photography Event Booking System — Complete Schema
-- MySQL 8+ Compatible
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pecs` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pecs`;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- users
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('admin','client') NOT NULL DEFAULT 'client',
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_role` (`role`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- services
-- ============================================================
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `deposit_percent` TINYINT UNSIGNED NOT NULL DEFAULT 50,
    `duration_hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
    `max_photos` INT UNSIGNED DEFAULT NULL,
    `features` JSON DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- bookings
-- ============================================================
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_ref` VARCHAR(20) NOT NULL UNIQUE,
    `client_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `status` ENUM('draft','pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'draft',
    `event_date` DATE NOT NULL,
    `event_address` VARCHAR(255) DEFAULT NULL,
    `event_city` VARCHAR(100) DEFAULT NULL,
    `event_notes` TEXT DEFAULT NULL,
    `guest_count` INT UNSIGNED DEFAULT NULL,
    `day_slot_index` TINYINT UNSIGNED DEFAULT NULL COMMENT '0,1,2 — assigned at approval',
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_client` (`client_id`),
    INDEX `idx_service` (`service_id`),
    INDEX `idx_event_date` (`event_date`),
    INDEX `idx_status` (`status`),
    INDEX `idx_date_status` (`event_date`, `status`),
    UNIQUE INDEX `uq_date_slot` (`event_date`, `day_slot_index`),
    CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bookings_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- payments
-- ============================================================
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT UNSIGNED NOT NULL,
    `payment_type` ENUM('full','deposit','balance') NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` VARCHAR(50) DEFAULT 'credit_card',
    `transaction_id` VARCHAR(100) DEFAULT NULL UNIQUE,
    `gateway_response` JSON DEFAULT NULL,
    `status` ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_booking` (`booking_id`),
    INDEX `idx_transaction` (`transaction_id`),
    CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- calendar_slots — pre-computed daily availability
-- ============================================================
DROP TABLE IF EXISTS `calendar_slots`;
CREATE TABLE `calendar_slots` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_date` DATE NOT NULL UNIQUE,
    `booked_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_slots` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `is_available` TINYINT(1) GENERATED ALWAYS AS (IF(`booked_count` < `max_slots`, 1, 0)) STORED,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_date` (`event_date`),
    INDEX `idx_available` (`is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- email_logs — audit trail
-- ============================================================
DROP TABLE IF EXISTS `email_logs`;
CREATE TABLE `email_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT UNSIGNED NOT NULL,
    `recipient` VARCHAR(100) NOT NULL,
    `type` ENUM('receipt','confirmation','approval','reminder') NOT NULL,
    `sent_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('sent','failed') DEFAULT 'sent',
    INDEX `idx_booking` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Seed Data: Admin account + Sample Services
-- ============================================================
INSERT INTO `users` (`role`, `full_name`, `email`, `phone`, `password`, `status`) VALUES
('admin', 'Admin Photographer', 'admin@pecs.com', '+1 555-000-0000', '$2y$10$Dfq5e6sLmwM6K93A3nlRzu5ogLO2qhMXTNS7uBzIrSu747vU0ylfu', 1);

INSERT INTO `services` (`name`, `slug`, `description`, `price`, `deposit_percent`, `duration_hours`, `max_photos`, `features`, `sort_order`) VALUES
('Portrait Session', 'portrait-session', 'Professional portrait photography for individuals or small groups.', 250.00, 50, 2.0, 30, '["1 retouched photo", "Online gallery", "1 outfit change"]', 1),
('Event Coverage', 'event-coverage', 'Full event coverage up to 4 hours for parties, gatherings, and corporate events.', 600.00, 50, 4.0, 100, '["100+ edited photos", "Online gallery", "Print release"]', 2),
('Wedding Package', 'wedding-package', 'Complete wedding day photography coverage with engagement session.', 2500.00, 50, 8.0, 400, '["Engagement session", "Online gallery", "Print release", "2 photographers", "Photo album"]', 3),
('Product Photography', 'product-photography', 'High-quality product shots for e-commerce and catalog use.', 180.00, 50, 3.0, 20, "['White background', 'Multiple angles', 'Commercial license']", 4);

INSERT INTO `calendar_slots` (`event_date`, `booked_count`, `max_slots`) VALUES
('2026-07-15', 0, 3),
('2026-07-16', 1, 3),
('2026-07-17', 2, 3),
('2026-07-18', 3, 3),
('2026-07-19', 0, 3),
('2026-07-20', 0, 3);
