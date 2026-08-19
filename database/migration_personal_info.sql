-- ============================================================
-- CampusVoice — Migration: Personal Information Updating System
-- Adds complete demographic, family, photo, and reference fields
-- ============================================================

-- 1. Alter students table
ALTER TABLE `students`
    ADD COLUMN `first_name` VARCHAR(100) NOT NULL DEFAULT '' AFTER `full_name`,
    ADD COLUMN `middle_name` VARCHAR(100) DEFAULT NULL AFTER `first_name`,
    ADD COLUMN `last_name` VARCHAR(100) NOT NULL DEFAULT '' AFTER `middle_name`,
    ADD COLUMN `extension_name` VARCHAR(20) DEFAULT NULL AFTER `last_name`,
    ADD COLUMN `civil_status` ENUM('Single', 'Married', 'Widowed', 'Separated') NOT NULL DEFAULT 'Single' AFTER `extension_name`,
    ADD COLUMN `birthdate` DATE DEFAULT NULL AFTER `civil_status`,
    ADD COLUMN `age` INT DEFAULT NULL AFTER `birthdate`,
    ADD COLUMN `address` TEXT DEFAULT NULL AFTER `age`,
    ADD COLUMN `occupation` VARCHAR(100) DEFAULT 'Student' AFTER `address`,
    ADD COLUMN `employer` VARCHAR(150) DEFAULT NULL AFTER `occupation`,
    ADD COLUMN `employer_address` TEXT DEFAULT NULL AFTER `employer`,
    ADD COLUMN `father_name` VARCHAR(150) DEFAULT NULL AFTER `employer_address`,
    ADD COLUMN `mother_name` VARCHAR(150) DEFAULT NULL AFTER `father_name`,
    ADD COLUMN `spouse_name` VARCHAR(150) DEFAULT NULL AFTER `mother_name`,
    ADD COLUMN `spouse_occupation` VARCHAR(100) DEFAULT NULL AFTER `spouse_name`,
    ADD COLUMN `spouse_employer` VARCHAR(150) DEFAULT NULL AFTER `spouse_occupation`,
    ADD COLUMN `profile_photo` VARCHAR(255) DEFAULT NULL AFTER `spouse_employer`,
    ADD COLUMN `signature_image` VARCHAR(255) DEFAULT NULL AFTER `profile_photo`;

-- 2. Create student_dependents table (Children / Dependents)
CREATE TABLE IF NOT EXISTS `student_dependents` (
    `dependent_id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `child_name` VARCHAR(150) NOT NULL,
    `child_age` INT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_student_id` (`student_id`),
    CONSTRAINT `fk_dependents_student` FOREIGN KEY (`student_id`) 
        REFERENCES `students`(`student_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create student_references table (2 Character / Academic / Cooperative References)
CREATE TABLE IF NOT EXISTS `student_references` (
    `reference_id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `reference_name` VARCHAR(150) NOT NULL,
    `relationship_or_affiliation` VARCHAR(100) DEFAULT 'BulSU Student / Faculty',
    `contact_number` VARCHAR(50) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_student_id` (`student_id`),
    CONSTRAINT `fk_references_student` FOREIGN KEY (`student_id`) 
        REFERENCES `students`(`student_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
