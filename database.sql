-- Library Management System Database Schema & Seed Data
-- University of Chakwal - Group 3
-- Compatible with MySQL 5.7+ / 8.0+ and MariaDB (XAMPP)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `fines`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `issues`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','librarian','member') NOT NULL DEFAULT 'member',
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: members
-- --------------------------------------------------------
CREATE TABLE `members` (
  `member_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `student_id` VARCHAR(50) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `contact` VARCHAR(30) NOT NULL,
  `address` TEXT NULL,
  `join_date` DATE NOT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  CONSTRAINT `fk_members_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: books
-- --------------------------------------------------------
CREATE TABLE `books` (
  `book_id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `author` VARCHAR(150) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `isbn` VARCHAR(30) UNIQUE NULL,
  `copies` INT NOT NULL DEFAULT 1,
  `status` ENUM('Available','Issued','Reserved') NOT NULL DEFAULT 'Available',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_books_title` (`title`),
  INDEX `idx_books_author` (`author`),
  INDEX `idx_books_category` (`category`),
  INDEX `idx_books_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: issues
-- --------------------------------------------------------
CREATE TABLE `issues` (
  `issue_id` INT AUTO_INCREMENT PRIMARY KEY,
  `book_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `issued_by` INT NOT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE NULL,
  `status` ENUM('Issued','Returned','Overdue') NOT NULL DEFAULT 'Issued',
  CONSTRAINT `fk_issues_books` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_issues_members` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_issues_users` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT,
  INDEX `idx_issues_member` (`member_id`),
  INDEX `idx_issues_book` (`book_id`),
  INDEX `idx_issues_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: fines
-- --------------------------------------------------------
CREATE TABLE `fines` (
  `fine_id` INT AUTO_INCREMENT PRIMARY KEY,
  `issue_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `overdue_days` INT NOT NULL DEFAULT 0,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME NULL,
  CONSTRAINT `fk_fines_issues` FOREIGN KEY (`issue_id`) REFERENCES `issues` (`issue_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fines_members` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE RESTRICT,
  INDEX `idx_fines_member` (`member_id`),
  INDEX `idx_fines_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: reservations
-- --------------------------------------------------------
CREATE TABLE `reservations` (
  `reservation_id` INT AUTO_INCREMENT PRIMARY KEY,
  `book_id` INT NOT NULL,
  `member_id` INT NOT NULL,
  `reserved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('Pending','Available','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  CONSTRAINT `fk_reservations_books` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reservations_members` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  INDEX `idx_reservations_member_book` (`member_id`, `book_id`),
  INDEX `idx_reservations_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Initial Settings Seed Data
-- --------------------------------------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('loan_period_days', '14'),
('fine_per_day', '10'),
('library_name', 'University of Chakwal Library'),
('currency_symbol', 'Rs. '),
('contact_email', 'library@uoc.edu.pk');

-- --------------------------------------------------------
-- Seed Users (Passwords: admin123, lib123, student123)
-- --------------------------------------------------------
INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `role`, `status`) VALUES
-- 1 Admin
(1, 'admin', 'admin@uoc.edu.pk', '$2y$10$twkOTzTU8mVfbWGbtM6fRuqyAY2UmRd32ShzoE0TPE25r2qDb9YUy', 'admin', 'Active'),

-- 2 Librarians
(2, 'librarian1', 'librarian1@uoc.edu.pk', '$2y$10$r1AvtvMj.K5LD6G3Nu9tmeP3krZdg5aszF6tyqJzRqcKLG6lBHLrC', 'librarian', 'Active'),
(3, 'librarian2', 'librarian2@uoc.edu.pk', '$2y$10$r1AvtvMj.K5LD6G3Nu9tmeP3krZdg5aszF6tyqJzRqcKLG6lBHLrC', 'librarian', 'Active'),

-- 5 Members (Students from Group 3, University of Chakwal)
(4, 'malaika', 'malaika.nisar@uoc.edu.pk', '$2y$10$i2iIwtfWwhtvDFaju9UBkOBUfpt/o1hOWjHi9E0YPqjDBOVer7ve.', 'member', 'Active'),
(5, 'zoha', 'zoha.fatima@uoc.edu.pk', '$2y$10$i2iIwtfWwhtvDFaju9UBkOBUfpt/o1hOWjHi9E0YPqjDBOVer7ve.', 'member', 'Active'),
(6, 'alisha', 'alisha.fatima@uoc.edu.pk', '$2y$10$i2iIwtfWwhtvDFaju9UBkOBUfpt/o1hOWjHi9E0YPqjDBOVer7ve.', 'member', 'Active'),
(7, 'alishba', 'alishba.abid@uoc.edu.pk', '$2y$10$i2iIwtfWwhtvDFaju9UBkOBUfpt/o1hOWjHi9E0YPqjDBOVer7ve.', 'member', 'Active'),
(8, 'isra', 'isra.aslam@uoc.edu.pk', '$2y$10$i2iIwtfWwhtvDFaju9UBkOBUfpt/o1hOWjHi9E0YPqjDBOVer7ve.', 'member', 'Active');

-- --------------------------------------------------------
-- Seed Members
-- --------------------------------------------------------
INSERT INTO `members` (`member_id`, `user_id`, `student_id`, `full_name`, `contact`, `address`, `join_date`, `status`) VALUES
(1, 4, 'UOC-ITEF2025-065', 'Malaika Nisar', '+92 300 1234567', 'Chakwal, Punjab, Pakistan', '2026-09-01', 'Active'),
(2, 5, 'UOC-ITEF2025-081', 'Zoha Fatima', '+92 301 2345678', 'Chakwal, Punjab, Pakistan', '2026-09-01', 'Active'),
(3, 6, 'UOC-ITEF2025-059', 'Alisha Fatima', '+92 302 3456789', 'Talagang Road, Chakwal', '2026-09-05', 'Active'),
(4, 7, 'UOC-ITEF2025-067', 'Alishba Abid', '+92 303 4567890', 'Rawalpindi Road, Chakwal', '2026-09-10', 'Active'),
(5, 8, 'UOC-ITEF2025-083', 'Isra Aslam', '+92 304 5678901', 'Bhaun Road, Chakwal', '2026-09-15', 'Active');

-- --------------------------------------------------------
-- Seed Books (20 Books Across Diverse Categories)
-- --------------------------------------------------------
INSERT INTO `books` (`book_id`, `title`, `author`, `category`, `isbn`, `copies`, `status`) VALUES
(1, 'Introduction to Algorithms, 4th Edition', 'Thomas H. Cormen, Charles E. Leiserson', 'Computer Science', '978-0262046305', 3, 'Available'),
(2, 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 'Software Engineering', '978-0132350884', 2, 'Issued'),
(3, 'Database System Concepts, 7th Edition', 'Abraham Silberschatz, Henry F. Korth', 'Database Systems', '978-0078022159', 2, 'Issued'),
(4, 'Computer Networks: A Systems Approach', 'Larry L. Peterson, Bruce S. Davie', 'Computer Networks', '978-0123850591', 1, 'Available'),
(5, 'Artificial Intelligence: A Modern Approach, 4th Edition', 'Stuart Russell, Peter Norvig', 'Artificial Intelligence', '978-0134610993', 1, 'Issued'),
(6, 'Operating System Concepts, 10th Edition', 'Abraham Silberschatz, Peter B. Galvin', 'Operating Systems', '978-1119456339', 2, 'Available'),
(7, 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides', 'Software Engineering', '978-0201633610', 2, 'Available'),
(8, 'Python Crash Course, 3rd Edition', 'Eric Matthes', 'Programming', '978-1718502703', 3, 'Available'),
(9, 'Web Development with Node and Express, 2nd Edition', 'Ethan Brown', 'Web Development', '978-1492053514', 2, 'Available'),
(10, 'Compilers: Principles, Techniques, and Tools', 'Alfred V. Aho, Monica S. Lam, Ravi Sethi', 'Computer Science', '978-0321486813', 1, 'Available'),
(11, 'Modern Operating Systems, 5th Edition', 'Andrew S. Tanenbaum, Herbert Bos', 'Operating Systems', '978-0137576258', 2, 'Available'),
(12, 'Cybersecurity Essentials', 'Charles J. Brooks, Christopher Grow', 'Cyber Security', '978-1119362395', 2, 'Available'),
(13, 'Hands-On Machine Learning with Scikit-Learn, Keras, and TensorFlow', 'Aurélien Géron', 'Machine Learning', '978-1098125974', 1, 'Available'),
(14, 'Data Structures and Algorithm Analysis in C++', 'Mark Allen Weiss', 'Computer Science', '978-0132847377', 2, 'Available'),
(15, 'Software Engineering: A Practitioner''s Approach, 9th Edition', 'Roger S. Pressman, Bruce R. Maxim', 'Software Engineering', '978-1259872976', 3, 'Available'),
(16, 'Discrete Mathematics and Its Applications, 8th Edition', 'Kenneth H. Rosen', 'Mathematics', '978-1259676512', 2, 'Available'),
(17, 'Cloud Computing: Concepts, Technology & Architecture', 'Thomas Erl, Ricardo Puttini', 'Cloud Computing', '978-0133387520', 2, 'Available'),
(18, 'Computer Organization and Design: The Hardware/Software Interface', 'David A. Patterson, John L. Hennessy', 'Computer Architecture', '978-0128122754', 1, 'Available'),
(19, 'Deep Learning (Adaptive Computation and Machine Learning)', 'Ian Goodfellow, Yoshua Bengio, Aaron Courville', 'Artificial Intelligence', '978-0262035613', 1, 'Reserved'),
(20, 'Effective Java, 3rd Edition', 'Joshua Bloch', 'Programming', '978-0134685991', 2, 'Available');

-- --------------------------------------------------------
-- Seed Issues
-- --------------------------------------------------------
-- Issue 1: Book 2 (Clean Code) to Member 1 (Malaika) - Active, not overdue
INSERT INTO `issues` (`issue_id`, `book_id`, `member_id`, `issued_by`, `issue_date`, `due_date`, `return_date`, `status`) VALUES
(1, 2, 1, 2, DATE_SUB(CURRENT_DATE, INTERVAL 4 DAY), DATE_ADD(CURRENT_DATE, INTERVAL 10 DAY), NULL, 'Issued'),

-- Issue 2: Book 3 (Database System Concepts) to Member 2 (Zoha) - Active, Overdue by 6 days
(2, 3, 2, 2, DATE_SUB(CURRENT_DATE, INTERVAL 20 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY), NULL, 'Overdue'),

-- Issue 3: Book 5 (Artificial Intelligence) to Member 3 (Alisha) - Active, not overdue
(3, 5, 3, 3, DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY), DATE_ADD(CURRENT_DATE, INTERVAL 12 DAY), NULL, 'Issued'),

-- Issue 4: Book 7 (Design Patterns) to Member 4 (Alishba) - Returned late, Fine was generated & paid
(4, 7, 4, 2, DATE_SUB(CURRENT_DATE, INTERVAL 25 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 11 DAY), DATE_SUB(CURRENT_DATE, INTERVAL 9 DAY), 'Returned');

-- --------------------------------------------------------
-- Seed Fines
-- --------------------------------------------------------
-- Fine 1: For Issue 2 (Zoha Fatima) - Overdue by 6 days (6 * 10 = Rs. 60) - Unpaid
INSERT INTO `fines` (`fine_id`, `issue_id`, `member_id`, `overdue_days`, `amount`, `status`, `created_at`, `paid_at`) VALUES
(1, 2, 2, 6, 60.00, 'Unpaid', DATE_SUB(NOW(), INTERVAL 6 DAY), NULL),

-- Fine 2: For Issue 4 (Alishba Abid) - Overdue by 2 days (2 * 10 = Rs. 20) - Paid
(2, 4, 4, 2, 20.00, 'Paid', DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY));

-- --------------------------------------------------------
-- Seed Reservations
-- --------------------------------------------------------
-- Reservation 1: Member 4 (Alishba) reserved Book 5 (AI - which is Issued to Alisha) - Pending
INSERT INTO `reservations` (`reservation_id`, `book_id`, `member_id`, `reserved_at`, `status`) VALUES
(1, 5, 4, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Pending'),

-- Reservation 2: Member 5 (Isra) reserved Book 19 (Deep Learning) - Marked Available for pickup
(2, 19, 5, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Available');
