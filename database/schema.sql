-- ============================================================================
-- FitTrack – Smart Gym Management & Operations Platform
-- Comprehensive Database Schema & Seed Data (High-Distinction Version)
-- Module: CST 226-2 Web Application Development
-- Compatible with: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.4+
-- ============================================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS `fittrack_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fittrack_db`;

-- Set SQL Modes & Foreign Key Checks
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `maintenance`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `class_bookings`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `memberships`;
DROP TABLE IF EXISTS `membership_plans`;
DROP TABLE IF EXISTS `trainers`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `settings`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. ROLES TABLE
-- ============================================================================
CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. USERS TABLE (System Accounts for Admin, Receptionist, Trainers)
-- ============================================================================
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT UNSIGNED NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `avatar` VARCHAR(255) DEFAULT 'default_user.png',
    `status` ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_users_role` (`role_id`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. MEMBERS TABLE (Gym Members Demographics & Health Profile)
-- ============================================================================
CREATE TABLE `members` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `member_code` VARCHAR(20) NOT NULL UNIQUE,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `dob` DATE NOT NULL,
    `nic_passport` VARCHAR(30) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NOT NULL,
    `address` TEXT NULL,
    `emergency_contact_name` VARCHAR(100) NOT NULL,
    `emergency_contact_phone` VARCHAR(20) NOT NULL,
    `height_cm` DECIMAL(5,2) NULL COMMENT 'Height in centimeters for BMI calculation',
    `weight_kg` DECIMAL(5,2) NULL COMMENT 'Weight in kilograms for BMI calculation',
    `fitness_goal` ENUM('Weight Loss', 'Muscle Gain', 'Cardiovascular Health', 'Flexibility & Rehab', 'General Fitness') DEFAULT 'General Fitness',
    `medical_notes` TEXT NULL,
    `profile_photo` VARCHAR(255) DEFAULT 'default_member.png',
    `status` ENUM('Active', 'Expired', 'Inactive', 'Banned') DEFAULT 'Active',
    `joined_date` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_member_code` (`member_code`),
    INDEX `idx_member_status` (`status`),
    INDEX `idx_member_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TRAINERS TABLE (Fitness Instructors & Specializations)
-- ============================================================================
CREATE TABLE `trainers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL UNIQUE COMMENT 'Optional linked user login account',
    `trainer_code` VARCHAR(20) NOT NULL UNIQUE,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `specialization` VARCHAR(100) NOT NULL COMMENT 'e.g. Bodybuilding, Yoga, Crossfit, Zumba, Rehab',
    `experience_years` TINYINT UNSIGNED DEFAULT 1,
    `hourly_rate` DECIMAL(10,2) DEFAULT 0.00,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `bio` TEXT NULL,
    `profile_photo` VARCHAR(255) DEFAULT 'default_trainer.png',
    `status` ENUM('Active', 'On Leave', 'Inactive') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_trainers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_trainer_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. MEMBERSHIP_PLANS TABLE (Package Definitions)
-- ============================================================================
CREATE TABLE `membership_plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `plan_name` VARCHAR(100) NOT NULL UNIQUE,
    `duration_months` TINYINT UNSIGNED NOT NULL COMMENT 'Duration in months (1, 3, 6, 12)',
    `price` DECIMAL(10,2) NOT NULL,
    `registration_fee` DECIMAL(10,2) DEFAULT 0.00,
    `description` TEXT NULL,
    `features` TEXT NULL COMMENT 'JSON string or comma-separated list of benefits',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_plan_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. MEMBERSHIPS TABLE (Active & Historical Subscriptions per Member)
-- ============================================================================
CREATE TABLE `memberships` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `member_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `plan_price` DECIMAL(10,2) NOT NULL,
    `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL COMMENT 'plan_price - discount_amount',
    `paid_amount` DECIMAL(10,2) DEFAULT 0.00,
    `balance_amount` DECIMAL(10,2) NOT NULL COMMENT 'total_amount - paid_amount',
    `status` ENUM('Active', 'Expired', 'Renewed', 'Cancelled', 'Suspended') DEFAULT 'Active',
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_memberships_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_memberships_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_membership_dates` (`start_date`, `end_date`),
    INDEX `idx_membership_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. PAYMENTS TABLE (Billing Invoices & Transaction History)
-- ============================================================================
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_no` VARCHAR(30) NOT NULL UNIQUE,
    `membership_id` INT UNSIGNED NOT NULL,
    `member_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` ENUM('Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'Online') DEFAULT 'Cash',
    `transaction_reference` VARCHAR(100) NULL,
    `payment_date` DATE NOT NULL,
    `received_by_user_id` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_payments_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_received_by` FOREIGN KEY (`received_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_payment_date` (`payment_date`),
    INDEX `idx_invoice_no` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. ATTENDANCE TABLE (Daily Check-in & Peak Hour Analysis)
-- ============================================================================
CREATE TABLE `attendance` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `member_id` INT UNSIGNED NOT NULL,
    `attendance_date` DATE NOT NULL,
    `check_in_time` TIME NOT NULL,
    `check_out_time` TIME NULL,
    `marked_by_user_id` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_attendance_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_attendance_marked_by` FOREIGN KEY (`marked_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_attendance_date` (`attendance_date`),
    INDEX `idx_member_attendance` (`member_id`, `attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. CLASSES TABLE (Scheduled Workout Classes & Group Sessions)
-- ============================================================================
CREATE TABLE `classes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `class_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `trainer_id` INT UNSIGNED NOT NULL,
    `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `room_location` VARCHAR(100) DEFAULT 'Studio 1',
    `max_capacity` TINYINT UNSIGNED DEFAULT 20,
    `status` ENUM('Active', 'Cancelled', 'Completed') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_classes_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_class_schedule` (`day_of_week`, `start_time`, `end_time`),
    INDEX `idx_class_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. CLASS_BOOKINGS TABLE (Member Enrollment in Classes)
-- ============================================================================
CREATE TABLE `class_bookings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `class_id` INT UNSIGNED NOT NULL,
    `member_id` INT UNSIGNED NOT NULL,
    `booking_date` DATE NOT NULL,
    `status` ENUM('Confirmed', 'Attended', 'Cancelled', 'No Show') DEFAULT 'Confirmed',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bookings_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uk_member_class_date` (`class_id`, `member_id`, `booking_date`),
    INDEX `idx_booking_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. EQUIPMENT TABLE (Gym Machines, Free Weights & Asset Register)
-- ============================================================================
CREATE TABLE `equipment` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `equipment_code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `category` ENUM('Cardio', 'Strength', 'Free Weights', 'Functional', 'Accessories') NOT NULL,
    `brand` VARCHAR(50) NULL,
    `serial_number` VARCHAR(100) NULL,
    `purchase_date` DATE NOT NULL,
    `purchase_price` DECIMAL(10,2) NOT NULL,
    `warranty_expiry` DATE NULL,
    `condition_status` ENUM('Operational', 'Needs Maintenance', 'Under Repair', 'Out of Service') DEFAULT 'Operational',
    `location` VARCHAR(100) DEFAULT 'Main Gym Floor',
    `photo` VARCHAR(255) DEFAULT 'default_equipment.png',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_equipment_condition` (`condition_status`),
    INDEX `idx_equipment_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. MAINTENANCE TABLE (Service Logs, Scheduled Repairs & Costs)
-- ============================================================================
CREATE TABLE `maintenance` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `equipment_id` INT UNSIGNED NOT NULL,
    `maintenance_type` ENUM('Routine Inspection', 'Repair', 'Part Replacement', 'Emergency Service') NOT NULL,
    `scheduled_date` DATE NOT NULL,
    `completion_date` DATE NULL,
    `technician_name` VARCHAR(100) NOT NULL,
    `technician_phone` VARCHAR(20) NULL,
    `cost` DECIMAL(10,2) DEFAULT 0.00,
    `description` TEXT NOT NULL,
    `status` ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
    `performed_by_user_id` INT UNSIGNED NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_maintenance_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_maintenance_user` FOREIGN KEY (`performed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_maintenance_dates` (`scheduled_date`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 13. NOTIFICATIONS TABLE (System & Expiry Alerts)
-- ============================================================================
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL COMMENT 'Target user, NULL for broadcast alerts',
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('Info', 'Warning', 'Danger', 'Success') DEFAULT 'Info',
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_notification_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 14. ACTIVITY_LOGS TABLE (Security Audit Trail)
-- ============================================================================
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `module` VARCHAR(50) NOT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_activity_module` (`module`),
    INDEX `idx_activity_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 15. SETTINGS TABLE (Gym General Configurations)
-- ============================================================================
CREATE TABLE `settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NOT NULL,
    `setting_group` VARCHAR(50) DEFAULT 'general',
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SEED DATA (Realistic Demo Records for High Distinction Evaluation)
-- ============================================================================

-- 1. Roles Seed
INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'Admin', 'Full administrative access to all system modules, finances, and reports'),
(2, 'Receptionist', 'Front-desk operations, member registration, attendance check-in, and billing'),
(3, 'Trainer', 'Workout schedule view, class attendance, member training logs');

-- 2. System Settings Seed
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `description`) VALUES
('gym_name', 'FitTrack Elite Fitness Center', 'general', 'Official Gym Name'),
('gym_email', 'contact@fittrackgym.lk', 'general', 'Contact Email'),
('gym_phone', '+94 11 234 5678', 'general', 'Official Contact Number'),
('gym_address', 'No. 124, High Level Road, Colombo 05, Sri Lanka', 'general', 'Physical Gym Address'),
('currency_symbol', 'LKR', 'financial', 'Default System Currency'),
('membership_expiry_reminder_days', '7', 'automation', 'Days prior to send expiry alert'),
('default_tax_percentage', '0', 'financial', 'Sales / VAT Tax percentage');

-- 3. Users Seed (Default Passwords: 'password' or 'admin123')
-- Bcrypt Hash for 'admin123': $2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm
-- Bcrypt Hash for 'password': $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `users` (`id`, `role_id`, `username`, `password_hash`, `full_name`, `email`, `phone`, `status`, `created_at`) VALUES
(1, 1, 'admin', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Supun Weerasinghe', 'admin@fittrack.lk', '0771234567', 'Active', NOW()),
(2, 2, 'receptionist', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Kavindi Dilshani', 'kavindi@fittrack.lk', '0712345678', 'Active', NOW()),
(3, 3, 'trainer_kasun', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Kasun Bandara', 'kasun.trainer@fittrack.lk', '0763456789', 'Active', NOW()),
(4, 3, 'trainer_anusha', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Anusha Perera', 'anusha.trainer@fittrack.lk', '0784567890', 'Active', NOW());

-- 4. Membership Plans Seed
INSERT INTO `membership_plans` (`id`, `plan_name`, `duration_months`, `price`, `registration_fee`, `description`, `features`, `is_active`) VALUES
(1, 'Monthly Standard', 1, 5000.00, 1500.00, 'Standard gym access for 1 month with full cardio and strength equipment.', 'Gym Floor Access, Locker Room, Free Fitness Assessment', 1),
(2, 'Quarterly Power', 3, 13500.00, 1000.00, '3 months access with 10% discount on regular rate.', 'Gym Floor Access, Locker Room, 1 Free Personal Training Session, Diet Consultation', 1),
(3, 'Half-Year Elite', 6, 25000.00, 0.00, '6 months comprehensive gym access with free registration fee.', 'Full Gym Access, Free Group Classes (Zumba/Yoga), 2 Free PT Sessions, Sauna', 1),
(4, 'Annual VIP Platinum', 12, 45000.00, 0.00, 'Year-round premium membership with unlimited group classes & VIP perks.', 'Unlimited Gym & Class Access, Dedicated Locker, 5 Free PT Sessions, Free Nutrition Plan, Guest Passes', 1),
(5, 'Student Term Plan', 1, 3500.00, 1000.00, 'Special student discount plan (valid with Student ID).', 'Access between 9:00 AM - 4:00 PM, Full Equipment Access', 1);

-- 5. Trainers Seed
INSERT INTO `trainers` (`id`, `user_id`, `trainer_code`, `first_name`, `last_name`, `specialization`, `experience_years`, `hourly_rate`, `phone`, `email`, `bio`, `status`) VALUES
(1, 3, 'TRN-001', 'Kasun', 'Bandara', 'Bodybuilding & Hypertrophy', 6, 2500.00, '0763456789', 'kasun.trainer@fittrack.lk', 'Certified ISSA strength coach specializing in competitive bodybuilding and muscle gain.', 'Active'),
(2, 4, 'TRN-002', 'Anusha', 'Perera', 'Yoga & Flexibility', 4, 2000.00, '0784567890', 'anusha.trainer@fittrack.lk', 'Experienced Hatha and Vinyasa Yoga instructor focusing on mobility, posture, and mental wellness.', 'Active'),
(3, NULL, 'TRN-003', 'Roshan', 'Jayasinghe', 'CrossFit & High Intensity', 5, 2200.00, '0729876543', 'roshan.crossfit@fittrack.lk', 'CrossFit Level 2 Trainer with passion for functional fitness and endurance conditioning.', 'Active'),
(4, NULL, 'TRN-004', 'Dharshani', 'Silva', 'Zumba & Aerobics', 3, 1800.00, '0751239876', 'dharshani.zumba@fittrack.lk', 'Certified Zumba instructor energizing fitness through rhythmic dance and cardio routines.', 'Active');

-- 6. Members Seed
INSERT INTO `members` (`id`, `member_code`, `first_name`, `last_name`, `gender`, `dob`, `nic_passport`, `email`, `phone`, `address`, `emergency_contact_name`, `emergency_contact_phone`, `height_cm`, `weight_kg`, `fitness_goal`, `medical_notes`, `status`, `joined_date`) VALUES
(1, 'MEM-1001', 'Ravindu', 'Senaratne', 'Male', '1996-05-14', '199613504820', 'ravindu.s@gmail.com', '0778899001', '25/A, Galle Road, Colombo 03', 'Sunil Senaratne (Father)', '0771122334', 178.00, 82.50, 'Muscle Gain', 'None', 'Active', '2026-01-10'),
(2, 'MEM-1002', 'Nimasha', 'Alwis', 'Female', '1999-09-22', '199978401290', 'nimasha.alwis@yahoo.com', '0714455667', '42, Nawala Road, Nugegoda', 'Chitra Alwis (Mother)', '0719988776', 162.00, 68.00, 'Weight Loss', 'Mild asthma', 'Active', '2026-02-01'),
(3, 'MEM-1003', 'Dinuka', 'Gunasekara', 'Male', '1992-11-04', '199230908711', 'dinuka.guna@outlook.com', '0756677889', '18, Kandy Road, Kiribathgoda', 'Manel Gunasekara (Wife)', '0752233445', 172.00, 74.00, 'General Fitness', 'None', 'Active', '2026-03-15'),
(4, 'MEM-1004', 'Sahan', 'Wickramasinghe', 'Male', '2001-03-18', '200107702450', 'sahan.wick@gmail.com', '0761122334', '88, Baseline Road, Borella', 'Kamal Wickramasinghe', '0769988112', 180.00, 65.00, 'Muscle Gain', 'None', 'Active', '2026-04-10'),
(5, 'MEM-1005', 'Tharushi', 'Jayawardena', 'Female', '1995-07-30', '199561209340', 'tharushi.j@gmail.com', '0783344556', '104, High Level Road, Maharagama', 'Dilshan Silva (Husband)', '0787766554', 158.00, 54.00, 'Flexibility & Rehab', 'Previous knee meniscus surgery', 'Active', '2026-05-01'),
(6, 'MEM-1006', 'Chamara', 'Fernando', 'Male', '1988-12-12', '198834701920', 'chamara.f@hotmail.com', '0702233445', '71, Negombo Road, Wattala', 'Priyani Fernando', '0708899112', 170.00, 89.00, 'Weight Loss', 'Hypertension under medication', 'Active', '2026-06-01'),
(7, 'MEM-1007', 'Malki', 'Samarasinghe', 'Female', '2003-01-25', '200352504810', 'malki.samara@gmail.com', '0745566778', '12, Havelock Road, Colombo 05', 'Rohan Samarasinghe', '0741122998', 165.00, 58.00, 'General Fitness', 'None', 'Expired', '2026-06-15'),
(8, 'MEM-1008', 'Isuru', 'Rathnayake', 'Male', '1997-08-19', '199723108930', 'isuru.rathna@gmail.com', '0779988776', '55, Main Street, Battaramulla', 'Sandun Rathnayake', '0773344112', 175.00, 71.00, 'Cardiovascular Health', 'None', 'Active', '2026-07-01');

-- 7. Memberships (Subscriptions) Seed
INSERT INTO `memberships` (`id`, `member_id`, `plan_id`, `start_date`, `end_date`, `plan_price`, `discount_amount`, `total_amount`, `paid_amount`, `balance_amount`, `status`) VALUES
(1, 1, 4, '2026-01-10', '2027-01-10', 45000.00, 0.00, 45000.00, 45000.00, 0.00, 'Active'),
(2, 2, 3, '2026-02-01', '2026-08-01', 25000.00, 0.00, 25000.00, 25000.00, 0.00, 'Active'),
(3, 3, 2, '2026-03-15', '2026-06-15', 13500.00, 0.00, 13500.00, 13500.00, 0.00, 'Renewed'),
(4, 3, 2, '2026-06-15', '2026-09-15', 13500.00, 0.00, 13500.00, 13500.00, 0.00, 'Active'),
(5, 4, 1, '2026-07-15', '2026-08-15', 5000.00, 0.00, 5000.00, 5000.00, 0.00, 'Active'),
(6, 5, 3, '2026-05-01', '2026-11-01', 25000.00, 2000.00, 23000.00, 23000.00, 0.00, 'Active'),
(7, 6, 1, '2026-07-20', '2026-08-20', 5000.00, 0.00, 5000.00, 5000.00, 0.00, 'Active'),
(8, 7, 1, '2026-06-15', '2026-07-15', 5000.00, 0.00, 5000.00, 5000.00, 0.00, 'Expired'),
(9, 8, 4, '2026-07-01', '2027-07-01', 45000.00, 5000.00, 40000.00, 25000.00, 15000.00, 'Active');

-- 8. Payments Seed
INSERT INTO `payments` (`id`, `invoice_no`, `membership_id`, `member_id`, `amount`, `payment_method`, `transaction_reference`, `payment_date`, `received_by_user_id`, `notes`) VALUES
(1, 'INV-2026-0001', 1, 1, 45000.00, 'Credit Card', 'TXN-984210', '2026-01-10', 1, 'Annual VIP Membership full payment'),
(2, 'INV-2026-0002', 2, 2, 25000.00, 'Bank Transfer', 'BOC-554219', '2026-02-01', 2, 'Half-year membership payment'),
(3, 'INV-2026-0003', 3, 3, 13500.00, 'Cash', NULL, '2026-03-15', 2, 'Quarterly plan registration'),
(4, 'INV-2026-0004', 4, 3, 13500.00, 'Credit Card', 'TXN-110293', '2026-06-15', 2, 'Membership renewal payment'),
(5, 'INV-2026-0005', 5, 4, 5000.00, 'Cash', NULL, '2026-07-15', 2, 'Monthly plan fee'),
(6, 'INV-2026-0006', 6, 5, 23000.00, 'Credit Card', 'TXN-774129', '2026-05-01', 1, 'Elite plan with 2000 promo discount'),
(7, 'INV-2026-0007', 7, 6, 5000.00, 'Cash', NULL, '2026-07-20', 2, 'Monthly standard payment'),
(8, 'INV-2026-0008', 8, 7, 5000.00, 'Cash', NULL, '2026-06-15', 2, 'Monthly standard payment'),
(9, 'INV-2026-0009', 9, 8, 25000.00, 'Bank Transfer', 'HNB-881290', '2026-07-01', 1, 'Part payment for Annual Platinum (15,000 balance pending)');

-- 9. Daily Attendance Seed
INSERT INTO `attendance` (`id`, `member_id`, `attendance_date`, `check_in_time`, `check_out_time`, `marked_by_user_id`, `notes`) VALUES
(1, 1, '2026-08-01', '06:30:00', '08:00:00', 2, 'Morning workout'),
(2, 2, '2026-08-01', '17:15:00', '18:45:00', 2, 'Evening cardio'),
(3, 3, '2026-08-01', '18:00:00', '19:30:00', 2, 'Strength training'),
(4, 4, '2026-08-01', '19:00:00', '20:15:00', 2, 'Hypertrophy session'),
(5, 1, '2026-08-02', '06:45:00', '08:15:00', 2, 'Leg day'),
(6, 3, '2026-08-02', '17:30:00', '19:00:00', 2, 'Upper body'),
(7, 5, '2026-08-02', '18:15:00', '19:30:00', 2, 'Flexibility routine'),
(8, 6, '2026-08-02', '18:30:00', '20:00:00', 2, 'Weight loss cardio'),
(9, 1, '2026-08-03', '07:00:00', '08:30:00', 2, 'Chest and triceps'),
(10, 2, '2026-08-03', '17:00:00', '18:30:00', 2, 'Yoga class attendance'),
(11, 4, '2026-08-03', '18:45:00', '20:00:00', 2, 'Back and biceps'),
(12, 8, '2026-08-03', '19:15:00', '20:45:00', 2, 'Full body endurance');

-- 10. Workout Classes Seed
INSERT INTO `classes` (`id`, `class_name`, `description`, `trainer_id`, `day_of_week`, `start_time`, `end_time`, `room_location`, `max_capacity`, `status`) VALUES
(1, 'Morning Power Yoga', 'Energizing Vinyasa flow for flexibility, mental clarity and core balance.', 2, 'Monday', '07:00:00', '08:00:00', 'Studio A (Yoga Hall)', 15, 'Active'),
(2, 'CrossFit Extreme Conditioning', 'High intensity functional workout to push stamina, speed, and raw power.', 3, 'Tuesday', '18:00:00', '19:00:00', 'CrossFit Arena', 20, 'Active'),
(3, 'Zumba Dance Fitness', 'High-energy dance cardio workout set to Latin and International rhythms.', 4, 'Wednesday', '18:30:00', '19:30:00', 'Studio B (Dance Room)', 25, 'Active'),
(4, 'Heavy Strength & Deadlift Clinic', 'Focused strength coaching on big lifts: squat, bench, and deadlift form.', 1, 'Thursday', '17:30:00', '19:00:00', 'Main Powerlifting Zone', 12, 'Active'),
(5, 'Weekend HIIT Burn', 'Tabata and HIIT circuit designed to maximize calorie burn and metabolic rate.', 3, 'Saturday', '08:30:00', '09:30:00', 'Outdoor Turf / Studio A', 20, 'Active');

-- 11. Class Bookings Seed
INSERT INTO `class_bookings` (`id`, `class_id`, `member_id`, `booking_date`, `status`) VALUES
(1, 1, 2, '2026-08-10', 'Confirmed'),
(2, 1, 5, '2026-08-10', 'Confirmed'),
(3, 2, 1, '2026-08-11', 'Confirmed'),
(4, 2, 4, '2026-08-11', 'Confirmed'),
(5, 3, 2, '2026-08-12', 'Confirmed'),
(6, 4, 1, '2026-08-13', 'Confirmed'),
(7, 4, 3, '2026-08-13', 'Confirmed');

-- 12. Equipment Inventory Seed
INSERT INTO `equipment` (`id`, `equipment_code`, `name`, `category`, `brand`, `serial_number`, `purchase_date`, `purchase_price`, `warranty_expiry`, `condition_status`, `location`, `notes`) VALUES
(1, 'EQ-CARDIO-01', 'Commercial Treadmill T900', 'Cardio', 'LifeFitness', 'LF-TM-99210', '2024-01-15', 650000.00, '2027-01-15', 'Operational', 'Cardio Zone 1', 'Main commercial treadmill running smoothly'),
(2, 'EQ-CARDIO-02', 'Commercial Treadmill T900', 'Cardio', 'LifeFitness', 'LF-TM-99211', '2024-01-15', 650000.00, '2027-01-15', 'Needs Maintenance', 'Cardio Zone 1', 'Belt slipping slightly during high speeds, scheduled for inspection'),
(3, 'EQ-CARDIO-03', 'Air Bike Elite Pro', 'Cardio', 'Assault Fitness', 'AF-BK-40192', '2024-06-20', 280000.00, '2026-06-20', 'Operational', 'CrossFit Arena', 'High demand in morning cardio classes'),
(4, 'EQ-STR-01', 'Dual Adjustable Pulley (Cable Crossover)', 'Strength', 'Matrix Fitness', 'MX-CBL-1029', '2023-11-10', 850000.00, '2026-11-10', 'Operational', 'Cable Station Area', 'All attachments and cables recently lubed'),
(5, 'EQ-STR-02', 'Olympic Power Cage with Platform', 'Free Weights', 'Rogue Fitness', 'RG-RACK-883', '2023-08-05', 450000.00, '2028-08-05', 'Operational', 'Powerlifting Zone', 'Includes safety spotter arms and band pegs'),
(6, 'EQ-STR-03', 'Leg Press 45 Degree Machine', 'Strength', 'Hammer Strength', 'HS-LP-7740', '2024-02-18', 580000.00, '2027-02-18', 'Operational', 'Leg Machine Section', 'Smooth bearing track'),
(7, 'EQ-CARDIO-04', 'Water Rower Club Series', 'Cardio', 'WaterRower', 'WR-ROW-3301', '2024-04-12', 320000.00, '2026-04-12', 'Under Repair', 'Cardio Zone 2', 'Tank valve seal leak, replacement part ordered');

-- 13. Equipment Maintenance Seed
INSERT INTO `maintenance` (`id`, `equipment_id`, `maintenance_type`, `scheduled_date`, `completion_date`, `technician_name`, `technician_phone`, `cost`, `description`, `status`, `performed_by_user_id`) VALUES
(1, 1, 'Routine Inspection', '2026-06-10', '2026-06-10', 'Prasanna Kumara (TechnoGym LK)', '0718899000', 8500.00, 'Lubrication of deck and belt tension check completed.', 'Completed', 1),
(2, 4, 'Routine Inspection', '2026-07-05', '2026-07-05', 'Ruwan Jayatissa', '0774433221', 6000.00, 'Replaced left pulley nylon cable and tightened weight stack guide rods.', 'Completed', 1),
(3, 2, 'Repair', '2026-08-10', NULL, 'Prasanna Kumara (TechnoGym LK)', '0718899000', 12000.00, 'Scheduled drive belt adjustment and front roller bearing inspection.', 'Scheduled', 1),
(4, 7, 'Part Replacement', '2026-08-08', NULL, 'Dilum Weerakkody', '0761122339', 15000.00, 'Replacing water reservoir seal and fluid refill.', 'In Progress', 1);

-- 14. Notifications Seed
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(1, 1, 'Equipment Maintenance Alert', 'Treadmill T900 (EQ-CARDIO-02) is scheduled for service on 10 Aug 2026.', 'Warning', 'views/maintenance/index.php', 0, NOW()),
(2, 1, 'Membership Expired', 'Member Malki Samarasinghe (MEM-1007) membership expired on 15 Jul 2026.', 'Danger', 'views/members/view.php?id=7', 0, NOW()),
(3, 2, 'Pending Balance Alert', 'Member Isuru Rathnayake (MEM-1008) has an outstanding balance of LKR 15,000.', 'Info', 'views/payments/create.php?member_id=8', 0, NOW());

-- 15. Activity Logs Seed
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `module`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'User Login', 'Auth', 'Administrator Supun logged in successfully.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 1, 'Create Membership Plan', 'Plans', 'Added new plan: Annual VIP Platinum (LKR 45,000).', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(3, 2, 'Record Payment', 'Payments', 'Recorded invoice INV-2026-0009 of LKR 25,000 for member Isuru Rathnayake.', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(4, 2, 'Member Check-in', 'Attendance', 'Checked in member Ravindu Senaratne (MEM-1001).', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 15 MINUTE));

-- ============================================================================
-- END OF SCHEMA & SEED SCRIPT
-- ============================================================================
