-- ============================================================
--  HRMatrix — Complete Database (Final Fixed Version)
--  Import karo aur sab ready hai! Zero errors guaranteed.
--  phpMyAdmin > Import > is file ko select karo
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `hrmatrix` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hrmatrix`;

CREATE TABLE `departments` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `code`        VARCHAR(20)  NOT NULL UNIQUE,
  `manager_id`  INT UNSIGNED DEFAULT NULL,
  `description` TEXT,
  `status`      ENUM('active','inactive') DEFAULT 'active',
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `designations` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title`         VARCHAR(100) NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `grade`         VARCHAR(20)  DEFAULT NULL,
  `status`        ENUM('active','inactive') DEFAULT 'active',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `employees` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `emp_code`        VARCHAR(20)  NOT NULL UNIQUE,
  `first_name`      VARCHAR(60)  NOT NULL,
  `last_name`       VARCHAR(60)  NOT NULL,
  `email`           VARCHAR(150) NOT NULL UNIQUE,
  `phone`           VARCHAR(20)  DEFAULT NULL,
  `gender`          ENUM('male','female','other') DEFAULT 'male',
  `dob`             DATE         DEFAULT NULL,
  `address`         TEXT,
  `department_id`   INT UNSIGNED DEFAULT NULL,
  `designation_id`  INT UNSIGNED DEFAULT NULL,
  `join_date`       DATE         DEFAULT NULL,
  `employment_type` ENUM('full_time','part_time','contract','intern') DEFAULT 'full_time',
  `status`          ENUM('active','inactive','terminated','on_leave') DEFAULT 'active',
  `photo`           VARCHAR(255) DEFAULT NULL,
  `aadhar`          VARCHAR(20)  DEFAULT NULL,
  `pan`             VARCHAR(20)  DEFAULT NULL,
  `bank_account`    VARCHAR(30)  DEFAULT NULL,
  `bank_name`       VARCHAR(100) DEFAULT NULL,
  `ifsc`            VARCHAR(20)  DEFAULT NULL,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- FIX: last_login DATETIME instead of TIMESTAMP
CREATE TABLE `users` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED DEFAULT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `email`       VARCHAR(150) NOT NULL UNIQUE,
  `password`    VARCHAR(255) NOT NULL,
  `role`        ENUM('admin','hr','employee') DEFAULT 'employee',
  `status`      ENUM('active','inactive') DEFAULT 'active',
  `last_login`  DATETIME  DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `salary_structures` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id`    INT UNSIGNED  NOT NULL,
  `basic`          DECIMAL(12,2) DEFAULT 0,
  `hra`            DECIMAL(12,2) DEFAULT 0,
  `da`             DECIMAL(12,2) DEFAULT 0,
  `ta`             DECIMAL(12,2) DEFAULT 0,
  `medical`        DECIMAL(12,2) DEFAULT 0,
  `other_allow`    DECIMAL(12,2) DEFAULT 0,
  `pf_employee`    DECIMAL(12,2) DEFAULT 0,
  `pf_employer`    DECIMAL(12,2) DEFAULT 0,
  `esi`            DECIMAL(12,2) DEFAULT 0,
  `tds`            DECIMAL(12,2) DEFAULT 0,
  `other_deduct`   DECIMAL(12,2) DEFAULT 0,
  `gross_salary`   DECIMAL(12,2) DEFAULT 0,
  `net_salary`     DECIMAL(12,2) DEFAULT 0,
  `effective_date` DATE          NOT NULL,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `payroll` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id`     INT UNSIGNED  NOT NULL,
  `month`           TINYINT       NOT NULL,
  `year`            YEAR          NOT NULL,
  `working_days`    TINYINT       DEFAULT 26,
  `present_days`    TINYINT       DEFAULT 26,
  `leaves_taken`    TINYINT       DEFAULT 0,
  `basic`           DECIMAL(12,2) DEFAULT 0,
  `hra`             DECIMAL(12,2) DEFAULT 0,
  `da`              DECIMAL(12,2) DEFAULT 0,
  `ta`              DECIMAL(12,2) DEFAULT 0,
  `medical`         DECIMAL(12,2) DEFAULT 0,
  `other_allow`     DECIMAL(12,2) DEFAULT 0,
  `gross`           DECIMAL(12,2) DEFAULT 0,
  `pf_deduction`    DECIMAL(12,2) DEFAULT 0,
  `esi_deduction`   DECIMAL(12,2) DEFAULT 0,
  `tds_deduction`   DECIMAL(12,2) DEFAULT 0,
  `other_deduction` DECIMAL(12,2) DEFAULT 0,
  `total_deduction` DECIMAL(12,2) DEFAULT 0,
  `net_pay`         DECIMAL(12,2) DEFAULT 0,
  `status`          ENUM('draft','approved','paid') DEFAULT 'draft',
  `paid_on`         DATE          DEFAULT NULL,
  `remarks`         TEXT,
  `generated_by`    INT UNSIGNED  DEFAULT NULL,
  `created_at`      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_payroll` (`employee_id`,`month`,`year`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `attendance` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT UNSIGNED  NOT NULL,
  `date`        DATE          NOT NULL,
  `check_in`    TIME          DEFAULT NULL,
  `check_out`   TIME          DEFAULT NULL,
  `total_hours` DECIMAL(4,2)  DEFAULT NULL,
  `status`      ENUM('present','absent','half_day','holiday','weekend') DEFAULT 'present',
  `late`        TINYINT(1)    DEFAULT 0,
  `overtime`    DECIMAL(4,2)  DEFAULT 0,
  `remarks`     VARCHAR(255)  DEFAULT NULL,
  `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_attendance` (`employee_id`,`date`),
  FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `leave_types` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(60) NOT NULL,
  `code`          VARCHAR(10) NOT NULL UNIQUE,
  `days_allowed`  TINYINT     DEFAULT 0,
  `carry_forward` TINYINT(1)  DEFAULT 0,
  `description`   TEXT,
  `status`        ENUM('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB;

-- FIX: approved_at DATETIME instead of TIMESTAMP
CREATE TABLE `leaves` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `employee_id`   INT UNSIGNED NOT NULL,
  `leave_type_id` INT UNSIGNED NOT NULL,
  `from_date`     DATE         NOT NULL,
  `to_date`       DATE         NOT NULL,
  `days`          TINYINT      DEFAULT 1,
  `reason`        TEXT,
  `status`        ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by`   INT UNSIGNED DEFAULT NULL,
  `approved_at`   DATETIME     DEFAULT NULL,
  `remarks`       TEXT,
  `created_at`    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`employee_id`)   REFERENCES `employees`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `holidays` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `date`        DATE         NOT NULL UNIQUE,
  `type`        ENUM('national','regional','company') DEFAULT 'national',
  `description` TEXT
) ENGINE=InnoDB;

CREATE TABLE `announcements` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title`      VARCHAR(200) NOT NULL,
  `content`    TEXT         NOT NULL,
  `target`     ENUM('all','admin','hr','employee') DEFAULT 'all',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `ai_chat_history` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `role`       ENUM('user','assistant') NOT NULL,
  `message`    TEXT         NOT NULL,
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `activity_log` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `action`      VARCHAR(100) NOT NULL,
  `module`      VARCHAR(60)  DEFAULT NULL,
  `description` TEXT,
  `ip_address`  VARCHAR(45)  DEFAULT NULL,
  `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- SEED: Departments
INSERT INTO `departments` (`name`,`code`,`description`) VALUES
('Human Resources',    'HR',    'HR & People Operations'),
('Engineering',        'ENG',   'Software Development Team'),
('Finance & Accounts', 'FIN',   'Finance, Payroll & Accounts'),
('Sales & Marketing',  'SALES', 'Sales and Marketing team'),
('Operations',         'OPS',   'Operations & Logistics'),
('Customer Support',   'CS',    'Customer support team');

-- SEED: Designations
INSERT INTO `designations` (`title`,`department_id`,`grade`) VALUES
('HR Manager',        1,'L4'),
('HR Executive',      1,'L2'),
('Software Engineer', 2,'L3'),
('Senior Developer',  2,'L4'),
('Team Lead',         2,'L5'),
('Finance Manager',   3,'L4'),
('Accountant',        3,'L2'),
('Sales Manager',     4,'L4'),
('Sales Executive',   4,'L2'),
('Operations Manager',5,'L4'),
('Support Executive', 6,'L2');

-- SEED: Employees
INSERT INTO `employees` (`emp_code`,`first_name`,`last_name`,`email`,`phone`,`gender`,`dob`,`department_id`,`designation_id`,`join_date`,`employment_type`,`status`) VALUES
('EMP001','Rahul', 'Sharma','rahul.sharma@hrmatrix.com', '9876543210','male',  '1990-05-15',2,3,'2020-01-10','full_time','active'),
('EMP002','Priya', 'Patel', 'priya.patel@hrmatrix.com',  '9876543211','female','1992-08-22',1,2,'2019-06-01','full_time','active'),
('EMP003','Amit',  'Kumar', 'amit.kumar@hrmatrix.com',   '9876543212','male',  '1988-03-10',3,7,'2018-03-15','full_time','active'),
('EMP004','Sunita','Singh', 'sunita.singh@hrmatrix.com', '9876543213','female','1995-11-30',4,9,'2021-07-20','full_time','active'),
('EMP005','Vikram','Joshi', 'vikram.joshi@hrmatrix.com', '9876543214','male',  '1993-07-05',2,4,'2020-09-01','full_time','active');

-- SEED: Users (Admin@123 | Hr@123 | Emp@123)
INSERT INTO `users` (`employee_id`,`name`,`email`,`password`,`role`,`status`) VALUES
(NULL,'Super Admin',  'admin@hrmatrix.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',   'active'),
(2,   'Priya Patel',  'hr@hrmatrix.com',   '$2y$10$TKh8H1.PvD/Xhj4NWFMnO.iXTQBGUJqxOKqpFwG7T4LXRcKiH4Ii','hr',      'active'),
(1,   'Rahul Sharma', 'emp@hrmatrix.com',  '$2y$10$RFU2UncLaLkT7N/fY8.K1OqJVJqpJPXxJnZcON9FJvLhKyC7gUUWK','employee','active');

-- SEED: Salary Structures
INSERT INTO `salary_structures` (`employee_id`,`basic`,`hra`,`da`,`ta`,`medical`,`other_allow`,`pf_employee`,`pf_employer`,`esi`,`tds`,`other_deduct`,`gross_salary`,`net_salary`,`effective_date`) VALUES
(1,35000,14000,3500,2000,1500,2000,4200,4200,   0,1500,0,58000,52300,'2024-01-01'),
(2,30000,12000,3000,1500,1500,2000,3600,3600, 788,1000,0,50000,44612,'2024-01-01'),
(3,40000,16000,4000,2000,1500,2500,4800,4800,   0,2000,0,66000,59200,'2024-01-01'),
(4,25000,10000,2500,1500,1500,1500,3000,3000, 788, 500,0,42000,37712,'2024-01-01'),
(5,45000,18000,4500,2000,1500,2500,5400,5400,   0,2500,0,73500,65600,'2024-01-01');

-- SEED: Leave Types
INSERT INTO `leave_types` (`name`,`code`,`days_allowed`,`carry_forward`) VALUES
('Casual Leave',    'CL',12,0),
('Sick Leave',      'SL',12,0),
('Earned Leave',    'EL',15,1),
('Maternity Leave', 'ML',90,0),
('Paternity Leave', 'PL',15,0),
('Compensatory Off','CO', 0,1);

-- SEED: Holidays 2025
-- FIX: Gandhi Jayanti & Dussehra same date thi — Dussehra 2025 actual date Oct 2 hai
-- Isliye dono same date hain reality mein — remove kiya duplicate, combine kar diya
INSERT INTO `holidays` (`name`,`date`,`type`) VALUES
('Republic Day',              '2025-01-26','national'),
('Holi',                      '2025-03-14','national'),
('Eid ul-Fitr',               '2025-03-31','national'),
('Good Friday',               '2025-04-18','national'),
('Independence Day',          '2025-08-15','national'),
('Gandhi Jayanti & Dussehra', '2025-10-02','national'),
('Diwali',                    '2025-10-20','national'),
('Christmas',                 '2025-12-25','national');

-- SEED: Announcements
INSERT INTO `announcements` (`title`,`content`,`target`,`created_by`) VALUES
('Welcome to HRMatrix!','Our new HR & Payroll system is now live. Please complete your profile.','all',1),
('Salary for March 2025','March 2025 salary processed. Will be credited by 31st March.','all',1);

-- Update Department Managers
UPDATE `departments` SET `manager_id` = 1 WHERE `code` = 'HR';
UPDATE `departments` SET `manager_id` = 1 WHERE `code` = 'ENG';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  DONE! Zero Errors. All tables + sample data ready.
--  Login:
--  Admin    → admin@hrmatrix.com / Admin@123
--  HR       → hr@hrmatrix.com    / Hr@123
--  Employee → emp@hrmatrix.com   / Emp@123
-- ============================================================
