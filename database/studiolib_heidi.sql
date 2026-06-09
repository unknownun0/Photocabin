-- ============================================================
-- The Photo Cabin - Complete HeidiSQL Import File
-- For use with HeidiSQL: File > Run SQL File...
-- ============================================================
-- Contains: Schema + Seed Data in one file

CREATE DATABASE IF NOT EXISTS `thephotocabin` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE `thephotocabin`;

-- -----------------------------------------------------------
-- Table: users
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','owner','customer') NOT NULL DEFAULT 'customer',
    `profile_image` VARCHAR(255) DEFAULT NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email` (`email`),
    KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: studios
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `studios`;
CREATE TABLE `studios` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `owner_id` INT(11) NOT NULL,
    `studio_name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(200) NOT NULL UNIQUE,
    `description` TEXT,
    `address` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT NULL,
    `state` VARCHAR(100) DEFAULT NULL,
    `country` VARCHAR(100) DEFAULT NULL,
    `hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `daily_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `rating` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    `capacity` INT(11) NOT NULL DEFAULT 1,
    `status` ENUM('active','inactive','pending') NOT NULL DEFAULT 'pending',
    `featured` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_owner` (`owner_id`),
    KEY `idx_city` (`city`),
    KEY `idx_status` (`status`),
    KEY `idx_featured` (`featured`),
    CONSTRAINT `fk_studios_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: studio_images
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `studio_images`;
CREATE TABLE `studio_images` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `studio_id` INT(11) NOT NULL,
    `image` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_studio` (`studio_id`),
    CONSTRAINT `fk_images_studio` FOREIGN KEY (`studio_id`) REFERENCES `studios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: amenities
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `amenities`;
CREATE TABLE `amenities` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `icon` VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: studio_amenities
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `studio_amenities`;
CREATE TABLE `studio_amenities` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `studio_id` INT(11) NOT NULL,
    `amenity_id` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_studio` (`studio_id`),
    KEY `idx_amenity` (`amenity_id`),
    CONSTRAINT `fk_sa_studio` FOREIGN KEY (`studio_id`) REFERENCES `studios`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sa_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: bookings
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `booking_number` VARCHAR(20) NOT NULL UNIQUE,
    `studio_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `booking_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `duration` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
    `booking_status` ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    `notes` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_booking_number` (`booking_number`),
    KEY `idx_studio` (`studio_id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_date` (`booking_date`),
    KEY `idx_booking_status` (`booking_status`),
    CONSTRAINT `fk_bookings_studio` FOREIGN KEY (`studio_id`) REFERENCES `studios`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: payments
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `booking_id` INT(11) NOT NULL,
    `transaction_reference` VARCHAR(100) NOT NULL UNIQUE,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('credit_card','debit_card','paypal','bank_transfer','cash') NOT NULL DEFAULT 'credit_card',
    `payment_status` ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_booking` (`booking_id`),
    KEY `idx_transaction` (`transaction_reference`),
    CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: reviews
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `booking_id` INT(11) NOT NULL,
    `studio_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `rating` TINYINT(1) NOT NULL DEFAULT 5,
    `review` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_booking` (`booking_id`),
    KEY `idx_studio` (`studio_id`),
    KEY `idx_user` (`user_id`),
    CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reviews_studio` FOREIGN KEY (`studio_id`) REFERENCES `studios`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: messages
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `sender_id` INT(11) NOT NULL,
    `receiver_id` INT(11) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sender` (`sender_id`),
    KEY `idx_receiver` (`receiver_id`),
    KEY `idx_read` (`is_read`),
    CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- -----------------------------------------------------------
-- Table: notifications
-- -----------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_read` (`is_read`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin (password: admin123)
INSERT INTO `users` (`full_name`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
('Admin User', 'admin@thephotocabin.com', '+1 555-000-0000', '$2y$10$Dfq5e6sLmwM6K93A3nlRzu5ogLO2qhMXTNS7uBzIrSu747vU0ylfu', 'admin', 1, '2024-01-01 00:00:00');

-- Owners (password: owner123)
INSERT INTO `users` (`full_name`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
('Sarah Johnson', 'sarah@thephotocabin.com', '+1 555-100-0001', '$2y$10$so4YIVTlKhhAhyf3NCwAcuOx20lkBEiaywfao3sJtNDmn6J5BZbcO', 'owner', 1, '2024-01-15 00:00:00'),
('Michael Chen', 'michael@thephotocabin.com', '+1 555-100-0002', '$2y$10$so4YIVTlKhhAhyf3NCwAcuOx20lkBEiaywfao3sJtNDmn6J5BZbcO', 'owner', 1, '2024-02-01 00:00:00'),
('Emily Davis', 'emily@thephotocabin.com', '+1 555-100-0003', '$2y$10$so4YIVTlKhhAhyf3NCwAcuOx20lkBEiaywfao3sJtNDmn6J5BZbcO', 'owner', 1, '2024-02-15 00:00:00'),
('James Wilson', 'james@thephotocabin.com', '+1 555-100-0004', '$2y$10$so4YIVTlKhhAhyf3NCwAcuOx20lkBEiaywfao3sJtNDmn6J5BZbcO', 'owner', 1, '2024-03-01 00:00:00');

-- Customers (password: customer123)
INSERT INTO `users` (`full_name`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
('Alice Thompson', 'alice@email.com', '+1 555-200-0001', '$2y$10$67LGifkkVeg3jf8Y3hiL.OKiLQvBG1zSpzHEascAIIQCMIP.INNqu', 'customer', 1, '2024-03-10 00:00:00'),
('Bob Martinez', 'bob@email.com', '+1 555-200-0002', '$2y$10$67LGifkkVeg3jf8Y3hiL.OKiLQvBG1zSpzHEascAIIQCMIP.INNqu', 'customer', 1, '2024-03-15 00:00:00'),
('Carol White', 'carol@email.com', '+1 555-200-0003', '$2y$10$67LGifkkVeg3jf8Y3hiL.OKiLQvBG1zSpzHEascAIIQCMIP.INNqu', 'customer', 1, '2024-03-20 00:00:00'),
('David Lee', 'david@email.com', '+1 555-200-0004', '$2y$10$67LGifkkVeg3jf8Y3hiL.OKiLQvBG1zSpzHEascAIIQCMIP.INNqu', 'customer', 1, '2024-04-01 00:00:00');

-- Studios
INSERT INTO `studios` (`owner_id`, `studio_name`, `slug`, `description`, `address`, `city`, `state`, `country`, `hourly_rate`, `daily_rate`, `rating`, `capacity`, `status`, `featured`, `created_at`) VALUES
(2, 'Luminous Studio NYC', 'luminous-studio-nyc', 'A premier photography studio located in the heart of Manhattan.', '350 5th Avenue', 'New York', 'NY', 'United States', 150.00, 900.00, 4.80, 10, 'active', 1, '2024-01-20 00:00:00'),
(2, 'Golden Hour Studio', 'golden-hour-studio', 'Sun-drenched studio with floor-to-ceiling windows.', '88 Franklin Street', 'New York', 'NY', 'United States', 120.00, 750.00, 4.50, 8, 'active', 1, '2024-02-01 00:00:00'),
(3, 'Creative Space LA', 'creative-space-la', 'Modern industrial studio in the Arts District.', '800 Traction Ave', 'Los Angeles', 'CA', 'United States', 200.00, 1200.00, 4.90, 15, 'active', 1, '2024-02-10 00:00:00'),
(3, 'Coastal Light Studio', 'coastal-light-studio', 'Beachfront studio in Santa Monica.', '101 Santa Monica Pier', 'Santa Monica', 'CA', 'United States', 175.00, 1000.00, 4.70, 12, 'active', 1, '2024-02-20 00:00:00'),
(4, 'Artisan Studio Chicago', 'artisan-studio-chicago', 'Rustic-chic studio in Chicago\'s West Loop.', '1000 W Fulton Market', 'Chicago', 'IL', 'United States', 100.00, 600.00, 4.30, 6, 'active', 0, '2024-03-01 00:00:00'),
(4, 'Pixel Perfect Studio', 'pixel-perfect-studio', 'High-tech photography studio.', '200 N Dearborn St', 'Chicago', 'IL', 'United States', 130.00, 800.00, 4.60, 8, 'active', 0, '2024-03-10 00:00:00'),
(5, 'Austin Creative Hub', 'austin-creative-hub', 'Versatile creative space in East Austin.', '500 E 6th Street', 'Austin', 'TX', 'United States', 85.00, 500.00, 4.20, 20, 'active', 0, '2024-03-15 00:00:00'),
(5, 'Desert Light Studio', 'desert-light-studio', 'Unique studio with desert landscapes.', '12000 FM 2222', 'Austin', 'TX', 'United States', 95.00, 550.00, 4.40, 10, 'active', 0, '2024-03-20 00:00:00');

-- Amenities
INSERT INTO `amenities` (`name`, `icon`) VALUES
('WiFi', 'fas fa-wifi'), ('Air Conditioning', 'fas fa-snowflake'),
('Heating', 'fas fa-thermometer-half'), ('Parking', 'fas fa-parking'),
('Natural Light', 'fas fa-sun'), ('Lighting Equipment', 'fas fa-lightbulb'),
('Backdrops', 'fas fa-paint-roller'), ('Green Screen', 'fas fa-chrome'),
('Makeup Room', 'fas fa-magic'), ('Changing Room', 'fas fa-tshirt'),
('Kitchen', 'fas fa-utensils'), ('Sound System', 'fas fa-music'),
('Prop Collection', 'fas fa-cube'), ('Outdoor Space', 'fas fa-tree'),
('Wheelchair Accessible', 'fas fa-wheelchair');

-- Studio Amenities
INSERT INTO `studio_amenities` (`studio_id`, `amenity_id`) VALUES
(1,1),(1,2),(1,3),(1,5),(1,6),(1,7),(1,9),(1,10),
(2,1),(2,2),(2,5),(2,6),(2,7),(2,10),(2,11),(2,14),
(3,1),(3,2),(3,3),(3,4),(3,6),(3,7),(3,8),(3,13),(3,15),
(4,1),(4,2),(4,4),(4,5),(4,6),(4,14),
(5,1),(5,2),(5,3),(5,7),(5,10),(5,12),(5,13),
(6,1),(6,2),(6,6),(6,7),(6,8),(6,9),(6,10),
(7,1),(7,2),(7,3),(7,4),(7,6),(7,13),(7,14),(7,15),
(8,1),(8,4),(8,5),(8,6),(8,7),(8,14);

-- Studio Images
INSERT INTO `studio_images` (`studio_id`, `image`) VALUES
(1, 'luminous1.jpg'),(1, 'luminous2.jpg'),(1, 'luminous3.jpg'),
(2, 'golden1.jpg'),(2, 'golden2.jpg'),
(3, 'creative1.jpg'),(3, 'creative2.jpg'),(3, 'creative3.jpg'),
(4, 'coastal1.jpg'),(4, 'coastal2.jpg');

-- Bookings
INSERT INTO `bookings` (`booking_number`, `studio_id`, `user_id`, `booking_date`, `start_time`, `end_time`, `duration`, `amount`, `payment_status`, `booking_status`, `notes`) VALUES
('TPC-001', 1, 6, '2024-04-15', '09:00:00', '12:00:00', 3.00, 450.00, 'paid', 'completed', 'Fashion portfolio shoot'),
('TPC-002', 1, 7, '2024-05-01', '10:00:00', '16:00:00', 6.00, 900.00, 'paid', 'confirmed', 'Product catalog photography'),
('TPC-003', 3, 6, '2024-05-05', '08:00:00', '12:00:00', 4.00, 800.00, 'pending', 'pending', 'Music video shoot'),
('TPC-004', 2, 8, '2024-04-20', '13:00:00', '17:00:00', 4.00, 480.00, 'paid', 'completed', 'Food photography'),
('TPC-005', 4, 9, '2024-05-10', '09:00:00', '15:00:00', 6.00, 1050.00, 'pending', 'pending', 'Editorial photoshoot'),
('TPC-006', 5, 7, '2024-04-25', '10:00:00', '13:00:00', 3.00, 300.00, 'paid', 'confirmed', 'Lifestyle blog shoot'),
('TPC-007', 7, 8, '2024-05-15', '12:00:00', '18:00:00', 6.00, 510.00, 'pending', 'pending', 'Workshop event'),
('TPC-008', 6, 9, '2024-04-18', '14:00:00', '17:00:00', 3.00, 390.00, 'paid', 'completed', 'Portrait session');

-- Payments
INSERT INTO `payments` (`booking_id`, `transaction_reference`, `amount`, `payment_method`, `payment_status`, `paid_at`) VALUES
(1, 'TXN-001', 450.00, 'credit_card', 'completed', '2024-04-10 10:05:00'),
(2, 'TXN-002', 900.00, 'paypal', 'completed', '2024-04-20 14:10:00'),
(4, 'TXN-003', 480.00, 'debit_card', 'completed', '2024-04-12 11:05:00'),
(6, 'TXN-004', 300.00, 'credit_card', 'completed', '2024-04-15 08:10:00'),
(8, 'TXN-005', 390.00, 'bank_transfer', 'completed', '2024-04-08 13:05:00');

-- Reviews
INSERT INTO `reviews` (`booking_id`, `studio_id`, `user_id`, `rating`, `review`) VALUES
(1, 1, 6, 5, 'Absolutely stunning studio! Highly recommend!'),
(4, 2, 8, 4, 'Great natural light studio. Perfect for food photography.'),
(8, 6, 9, 5, 'Excellent studio with great equipment. Will book again!');

-- Messages
INSERT INTO `messages` (`sender_id`, `receiver_id`, `message`, `is_read`) VALUES
(6, 2, 'Hi Sarah! I loved shooting at Luminous Studio. Do you have availability next month?', 1),
(2, 6, 'Thank you Alice! Let me check our calendar.', 1),
(8, 3, 'Hello! I am interested in booking Creative Space LA for June.', 0);

-- Notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `is_read`) VALUES
(6, 'Booking Confirmed', 'Your booking TPC-001 has been completed.', 1),
(2, 'New Review', 'You received a new 5-star review!', 1),
(3, 'New Booking Request', 'You have a new booking request for Creative Space LA.', 0);
