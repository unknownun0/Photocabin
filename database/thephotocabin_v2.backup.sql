-- ============================================================
-- The Photo Cabin v2 â€” Complete HeidiSQL Schema + Seed Data
-- ============================================================
CREATE DATABASE IF NOT EXISTS `thephotocabin_v2` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `thephotocabin_v2`;

DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','client','photo') NOT NULL DEFAULT 'client',
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email` (`email`),
    KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `bookings` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `client_id` INT(11) NOT NULL,
    `place` VARCHAR(255) DEFAULT NULL,
    `booking_date` DATE DEFAULT NULL,
    `booking_time` TIME DEFAULT NULL,
    `event` VARCHAR(200) DEFAULT NULL,
    `details` TEXT DEFAULT NULL,
    `package` VARCHAR(100) DEFAULT NULL,
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `payment_type` ENUM('full','half') NOT NULL DEFAULT 'full',
    `payment_status` ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    `booking_status` ENUM('pending','approved') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_client` (`client_id`),
    KEY `idx_date` (`booking_date`),
    KEY `idx_status` (`booking_status`),
    CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed data (bcrypt-hashed passwords)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`) VALUES
('Admin User',   'admin@gmail.com', '$2y$10$DThMPo6ElCGgB6zg5w6xB.pW2hydUa0NmbQKFN0moyiwLYPkkQ6ey', 'admin',  'active'),
('Migs Client',  'migs@gmail.com',  '$2y$10$Chfc4DOLlpxdAbaOh2e/ae0HNA2OEgnX4015nJ9jq4.uFBVphD3c6', 'client', 'active'),
('Photo Worker', 'photo@gmail.com', '$2y$10$.3Krc0Jj3SRHevvvly/vYuSsrERpkxaPmmjk8Kj3ktqftzHN1hOPy', 'photo',  'active');

INSERT INTO `bookings` (`client_id`, `place`, `booking_date`, `booking_time`, `event`, `details`, `package`, `payment_method`, `payment_type`, `payment_status`, `booking_status`) VALUES
(2, 'Grand Hall, Makati',       '2026-07-15', '10:00:00', 'Wedding Coverage',      'Full wedding day coverage with 2 photographers',       'Premium',  'credit_card', 'half',  'paid',  'approved'),
(2, 'Rooftop Studio, BGC',     '2026-07-18', '14:00:00', 'Corporate Event',       'Product launch event photography',                   'Standard', 'bank_transfer', 'full', 'paid',  'approved'),
(2, 'Garden Venue, Tagaytay',  '2026-07-22', '08:00:00', 'Debut Celebration',     '18th birthday debut coverage with family portraits',  'Premium',  'gcash',        'half',  'unpaid', 'pending'),
(2, 'Beach Resort, Batangas',  '2026-07-25', '16:00:00', 'Engagement Shoot',      'Sunset engagement session with styling',              'Luxury',   'credit_card', 'full', 'paid',  'approved'),
(2, 'Studio A, Quezon City',   '2026-08-01', '09:00:00', 'Portrait Session',      'Professional headshots and personal branding',        'Basic',    'gcash',        'half',  'paid',  'pending'),
(2, 'Convention Center, Pasay','2026-08-05', '11:00:00', 'Fashion Show',          'Runway and backstage event coverage',                 'Standard', 'bank_transfer', 'full', 'unpaid', 'pending');
