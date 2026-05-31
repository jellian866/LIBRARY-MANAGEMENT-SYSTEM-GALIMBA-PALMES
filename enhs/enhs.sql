-- ======================================================
-- Esperanza National High School Library Management System
-- Database: enhs_library
-- Complete SQL Script
-- ======================================================

-- Drop database if exists (optional - be careful with this!)
-- DROP DATABASE IF EXISTS `enhs_library`;

-- Create database
CREATE DATABASE IF NOT EXISTS `enhs_library` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `enhs_library`;

-- ======================================================
-- TABLE: users
-- ======================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100),
    `full_name` VARCHAR(100) NOT NULL,
    `user_type` ENUM('admin', 'librarian', 'staff') DEFAULT 'staff',
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================
-- TABLE: books
-- ======================================================
DROP TABLE IF EXISTS `books`;
CREATE TABLE `books` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `isbn` VARCHAR(20) UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(100),
    `publisher` VARCHAR(100),
    `year_published` YEAR,
    `category` VARCHAR(50),
    `quantity` INT DEFAULT 1,
    `available_quantity` INT DEFAULT 1,
    `location` VARCHAR(50),
    `status` ENUM('available', 'borrowed', 'damaged', 'lost') DEFAULT 'available',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================
-- TABLE: members
-- ======================================================
DROP TABLE IF EXISTS `members`;
CREATE TABLE `members` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `member_id` VARCHAR(20) UNIQUE NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100),
    `phone` VARCHAR(15),
    `address` TEXT,
    `member_type` ENUM('student', 'faculty', 'staff') DEFAULT 'student',
    `grade_level` VARCHAR(20),
    `section` VARCHAR(100),
    `status` ENUM('active', 'suspended', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================
-- TABLE: circulation (Borrowing records)
-- ======================================================
DROP TABLE IF EXISTS `circulation`;
CREATE TABLE `circulation` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `book_id` INT,
    `member_id` INT,
    `user_id` INT,
    `borrow_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `return_date` DATE,
    `status` ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    `renewal_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================
-- TABLE: fines
-- ======================================================
DROP TABLE IF EXISTS `fines`;
CREATE TABLE `fines` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `circulation_id` INT,
    `member_id` INT,
    `amount` DECIMAL(10,2),
    `fine_type` ENUM('overdue', 'damage', 'lost') DEFAULT 'overdue',
    `status` ENUM('unpaid', 'paid') DEFAULT 'unpaid',
    `issued_date` DATE,
    `paid_date` DATE,
    FOREIGN KEY (`circulation_id`) REFERENCES `circulation`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================================================
-- INDEXES for better performance
-- ======================================================
CREATE INDEX idx_books_title ON `books`(`title`);
CREATE INDEX idx_books_author ON `books`(`author`);
CREATE INDEX idx_books_isbn ON `books`(`isbn`);
CREATE INDEX idx_books_category ON `books`(`category`);
CREATE INDEX idx_members_member_id ON `members`(`member_id`);
CREATE INDEX idx_members_full_name ON `members`(`full_name`);
CREATE INDEX idx_members_type ON `members`(`member_type`);
CREATE INDEX idx_circulation_status ON `circulation`(`status`);
CREATE INDEX idx_circulation_borrow_date ON `circulation`(`borrow_date`);
CREATE INDEX idx_circulation_due_date ON `circulation`(`due_date`);
CREATE INDEX idx_circulation_member ON `circulation`(`member_id`);
CREATE INDEX idx_circulation_book ON `circulation`(`book_id`);
CREATE INDEX idx_fines_status ON `fines`(`status`);
CREATE INDEX idx_fines_member ON `fines`(`member_id`);

-- ======================================================
-- SAMPLE DATA
-- ======================================================

-- ----------------------------------------------------
-- Insert default admin user (password: admin123)
-- ----------------------------------------------------
INSERT INTO `users` (`username`, `password`, `email`, `full_name`, `user_type`, `status`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@enhs.edu.ph', 'System Administrator', 'admin', 'active');

-- ----------------------------------------------------
-- Insert additional users
-- ----------------------------------------------------
INSERT INTO `users` (`username`, `password`, `email`, `full_name`, `user_type`, `status`) VALUES
('librarian1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'librarian@enhs.edu.ph', 'Maria Librarian', 'librarian', 'active'),
('staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff@enhs.edu.ph', 'John Staff', 'staff', 'active');

-- ----------------------------------------------------
-- Insert sample books (ENHS Curriculum Focused)
-- ----------------------------------------------------
INSERT INTO `books` (`isbn`, `title`, `author`, `publisher`, `year_published`, `category`, `quantity`, `available_quantity`, `location`) VALUES
-- English Books
('978-971-06-9380-1', 'English Communication Arts and Skills', 'Milagros G. Lapid', 'Phoenix Publishing', 2020, 'English', 5, 5, 'ENG-001'),
('978-971-07-4280-6', '21st Century Literature from the Philippines', 'Luzviminda D. Santos', 'SIBS Publishing', 2021, 'English', 4, 4, 'ENG-002'),

-- Filipino Books
('978-971-07-4281-3', 'Filipino sa Bagong Milenyo', 'Rolando A. Bernales', 'SIBS Publishing', 2022, 'Filipino', 4, 4, 'FIL-001'),
('978-621-8035-45-0', 'Panitikang Filipino', 'Vilma C. Ambat', 'Vibal Group', 2021, 'Filipino', 3, 3, 'FIL-002'),

-- Mathematics Books
('978-621-8035-51-1', 'Mathematics for the 21st Century', 'Ferdinand C. Pascual', 'Vibal Group', 2022, 'Mathematics', 5, 5, 'MATH-001'),
('978-971-07-4290-5', 'General Mathematics', 'Renato C. Reyes', 'SIBS Publishing', 2022, 'Mathematics', 4, 4, 'MATH-002'),
('978-971-06-9395-5', 'Statistics and Probability', 'Eduardo R. Dela Cruz', 'Phoenix Publishing', 2021, 'Mathematics', 3, 3, 'MATH-003'),

-- Science Books
('978-971-07-4278-3', 'Science in Today\'s World', 'Evelyn T. Sarte', 'SIBS Publishing', 2021, 'Science', 4, 4, 'SCI-001'),
('978-621-8035-55-9', 'General Biology', 'Maria Cristina B. Santos', 'Vibal Group', 2022, 'Science', 3, 3, 'SCI-002'),
('978-971-06-9405-1', 'Earth and Life Science', 'Gregorio C. Mercado', 'Phoenix Publishing', 2021, 'Science', 3, 3, 'SCI-003'),

-- Social Studies/History
('978-971-07-4356-8', 'Philippine History and Government', 'Gregorio F. Zaide', 'SIBS Publishing', 2020, 'History', 3, 3, 'HIST-001'),
('978-621-8035-60-3', 'Understanding Culture, Society and Politics', 'Myla M. Arcinas', 'Vibal Group', 2022, 'Social Science', 4, 4, 'SOC-001'),

-- Computer/ICT Books
('978-621-8035-85-6', 'Introduction to Computer Science', 'Jose M. Santos', 'Vibal Group', 2023, 'Computer', 4, 4, 'COMP-001'),
('978-971-07-4390-2', 'Computer Programming (Java)', 'Roberto C. Villanueva', 'SIBS Publishing', 2022, 'Computer', 3, 3, 'COMP-002'),
('978-971-06-9410-5', 'Web Development Fundamentals', 'Angelica R. Fernandez', 'Phoenix Publishing', 2023, 'Computer', 3, 3, 'COMP-003'),

-- MAPEH Books
('978-621-8035-90-0', 'MAPEH for Life', 'Cristina G. Rivera', 'Vibal Group', 2023, 'MAPEH', 3, 3, 'MAPEH-001'),
('978-971-07-4295-0', 'Physical Education and Health', 'Ramon C. Santos', 'SIBS Publishing', 2022, 'MAPEH', 4, 4, 'MAPEH-002'),

-- TLE Books
('978-971-06-9415-0', 'Cookery NC II', 'Luzviminda M. Reyes', 'Phoenix Publishing', 2022, 'TLE', 3, 3, 'TLE-001'),
('978-621-8035-95-5', 'Bread and Pastry Production', 'Maria Theresa Cruz', 'Vibal Group', 2023, 'TLE', 2, 2, 'TLE-002'),

-- Reference Books
('978-971-06-9420-4', 'Practical Research 1', 'Josefina O. Santos', 'Phoenix Publishing', 2021, 'Research', 5, 5, 'REF-001'),
('978-971-07-4300-1', 'Practical Research 2', 'Roberto M. Garcia', 'SIBS Publishing', 2022, 'Research', 5, 5, 'REF-002');

-- ----------------------------------------------------
-- Insert sample members (Students, Faculty, Staff)
-- ----------------------------------------------------
INSERT INTO `members` (`member_id`, `full_name`, `email`, `phone`, `member_type`, `grade_level`, `section`, `status`) VALUES

-- Grade 11 Students
('2024-001', 'Juan Dela Cruz', 'juan.delacruz@enhs.edu.ph', '09123456789', 'student', 'Grade 11', 'STEM A', 'active'),
('2024-002', 'Maria Santos', 'maria.santos@enhs.edu.ph', '09234567890', 'student', 'Grade 11', 'STEM A', 'active'),
('2024-003', 'Jose Rizal', 'jose.rizal@enhs.edu.ph', '09345678901', 'student', 'Grade 11', 'STEM B', 'active'),
('2024-004', 'Andres Bonifacio', 'andres.bonifacio@enhs.edu.ph', '09456789012', 'student', 'Grade 11', 'ABM', 'active'),
('2024-005', 'Gabriela Silang', 'gabriela.silang@enhs.edu.ph', '09567890123', 'student', 'Grade 11', 'HUMSS', 'active'),
('2024-006', 'Apolinario Mabini', 'apolinario.mabini@enhs.edu.ph', '09678901234', 'student', 'Grade 11', 'TVL-ICT', 'active'),
('2024-007', 'Melchora Aquino', 'melchora.aquino@enhs.edu.ph', '09789012345', 'student', 'Grade 11', 'GAS', 'active'),
('2024-008', 'Antonio Luna', 'antonio.luna@enhs.edu.ph', '09890123456', 'student', 'Grade 11', 'STEM B', 'active'),
('2024-009', 'Emilio Aguinaldo', 'emilio.aguinaldo@enhs.edu.ph', '09901234567', 'student', 'Grade 11', 'ABM', 'suspended'),
('2024-010', 'Ninoy Aquino', 'ninoy.aquino@enhs.edu.ph', '09112345678', 'student', 'Grade 11', 'HUMSS', 'active'),

-- Grade 12 Students
('2024-011', 'Corazon Aquino', 'corazon.aquino@enhs.edu.ph', '09223456789', 'student', 'Grade 12', 'STEM A', 'active'),
('2024-012', 'Ferdinand Marcos', 'ferdinand.marcos@enhs.edu.ph', '09334567890', 'student', 'Grade 12', 'STEM B', 'active'),
('2024-013', 'Manuel Quezon', 'manuel.quezon@enhs.edu.ph', '09445678901', 'student', 'Grade 12', 'ABM', 'active'),
('2024-014', 'Sergio Osmeña', 'sergio.osmena@enhs.edu.ph', '09556789012', 'student', 'Grade 12', 'HUMSS', 'active'),
('2024-015', 'Ramon Magsaysay', 'ramon.magsaysay@enhs.edu.ph', '09667890123', 'student', 'Grade 12', 'TVL-ICT', 'active'),
('2024-016', 'Diosdado Macapagal', 'diosdado.macapagal@enhs.edu.ph', '09778901234', 'student', 'Grade 12', 'GAS', 'active'),
('2024-017', 'Gloria Macapagal', 'gloria.macapagal@enhs.edu.ph', '09889012345', 'student', 'Grade 12', 'STEM A', 'active'),
('2024-018', 'Benigno Aquino', 'benigno.aquino@enhs.edu.ph', '09990123456', 'student', 'Grade 12', 'ABM', 'active'),

-- Faculty Members
('FAC-001', 'Dr. Emilia Garcia', 'emilia.garcia@enhs.edu.ph', '09111111111', 'faculty', 'N/A', 'English Department', 'active'),
('FAC-002', 'Prof. Ricardo Cruz', 'ricardo.cruz@enhs.edu.ph', '09222222222', 'faculty', 'N/A', 'Mathematics Department', 'active'),
('FAC-003', 'Mrs. Lourdes Villanueva', 'lourdes.villanueva@enhs.edu.ph', '09333333333', 'faculty', 'N/A', 'Science Department', 'active'),
('FAC-004', 'Mr. Manuel Santos', 'manuel.santos@enhs.edu.ph', '09444444444', 'faculty', 'N/A', 'Filipino Department', 'active'),
('FAC-005', 'Dr. Fe Reyes', 'fe.reyes@enhs.edu.ph', '09555555555', 'faculty', 'N/A', 'MAPEH Department', 'active'),
('FAC-006', 'Ms. Cristina Rivera', 'cristina.rivera@enhs.edu.ph', '09666666666', 'faculty', 'N/A', 'TLE Department', 'active'),
('FAC-007', 'Mr. Jose Santos', 'jose.santos@enhs.edu.ph', '09777777777', 'faculty', 'N/A', 'Computer Department', 'active'),
('FAC-008', 'Dr. Maria Bernales', 'maria.bernales@enhs.edu.ph', '09888888888', 'faculty', 'N/A', 'Social Science Department', 'active'),

-- Staff Members
('STF-001', 'Ana Reyes', 'ana.reyes@enhs.edu.ph', '09999999999', 'staff', 'N/A', 'Library', 'active'),
('STF-002', 'Pedro Fernandez', 'pedro.fernandez@enhs.edu.ph', '09101010101', 'staff', 'N/A', 'Registrar', 'active'),
('STF-003', 'Rosa Mendiola', 'rosa.mendiola@enhs.edu.ph', '09202020202', 'staff', 'N/A', 'Library', 'active'),
('STF-004', 'Lito Cruz', 'lito.cruz@enhs.edu.ph', '09303030303', 'staff', 'N/A', 'Administration', 'active'),
('STF-005', 'Nelia Santos', 'nelia.santos@enhs.edu.ph', '09404040404', 'staff', 'N/A', 'Guidance Office', 'inactive');

-- ----------------------------------------------------
-- Insert sample circulation records (Borrowings)
-- ----------------------------------------------------
INSERT INTO `circulation` (`book_id`, `member_id`, `user_id`, `borrow_date`, `due_date`, `return_date`, `status`) VALUES

-- Currently Active Borrowings (borrowed)
(1, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL, 'borrowed'),
(3, 2, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL, 'borrowed'),
(5, 4, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL, 'borrowed'),
(8, 6, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'borrowed'),
(11, 8, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, 'borrowed'),
(14, 10, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 'borrowed'),
(16, 12, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), NULL, 'borrowed'),
(18, 14, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 13 DAY), NULL, 'borrowed'),

-- Overdue Borrowings
(2, 16, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 'borrowed'),
(7, 18, 1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL, 'borrowed'),
(12, 3, 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), NULL, 'borrowed'),
(15, 5, 1, DATE_SUB(CURDATE(), INTERVAL 22 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), NULL, 'borrowed'),

-- Faculty/Staff Borrowings
(4, 19, 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 'borrowed'),
(9, 22, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL, 'borrowed'),
(13, 25, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, 'borrowed'),
(17, 27, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), NULL, 'borrowed'),

-- Returned Borrowings (History)
(1, 3, 1, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 31 DAY), DATE_SUB(CURDATE(), INTERVAL 32 DAY), 'returned'),
(3, 5, 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 26 DAY), DATE_SUB(CURDATE(), INTERVAL 28 DAY), 'returned'),
(5, 7, 1, DATE_SUB(CURDATE(), INTERVAL 35 DAY), DATE_SUB(CURDATE(), INTERVAL 21 DAY), DATE_SUB(CURDATE(), INTERVAL 22 DAY), 'returned'),
(6, 9, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'returned'),
(8, 11, 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'returned'),
(10, 13, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'returned'),
(2, 15, 1, DATE_SUB(CURDATE(), INTERVAL 55 DAY), DATE_SUB(CURDATE(), INTERVAL 41 DAY), DATE_SUB(CURDATE(), INTERVAL 43 DAY), 'returned'),
(4, 17, 1, DATE_SUB(CURDATE(), INTERVAL 50 DAY), DATE_SUB(CURDATE(), INTERVAL 36 DAY), DATE_SUB(CURDATE(), INTERVAL 38 DAY), 'returned');

-- ----------------------------------------------------
-- Insert sample fines
-- ----------------------------------------------------
INSERT INTO `fines` (`circulation_id`, `member_id`, `amount`, `fine_type`, `status`, `issued_date`, `paid_date`) VALUES

-- Unpaid Fines (from overdue borrowings)
(9, 16, 30.00, 'overdue', 'unpaid', DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL),
(10, 18, 20.00, 'overdue', 'unpaid', DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL),
(11, 3, 55.00, 'overdue', 'unpaid', DATE_SUB(CURDATE(), INTERVAL 11 DAY), NULL),
(12, 5, 40.00, 'overdue', 'unpaid', DATE_SUB(CURDATE(), INTERVAL 8 DAY), NULL),

-- Paid Fines
(19, 3, 75.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 35 DAY), DATE_SUB(CURDATE(), INTERVAL 33 DAY)),
(20, 5, 50.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 28 DAY)),
(21, 7, 35.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY)),
(22, 9, 25.00, 'damage', 'paid', DATE_SUB(CURDATE(), INTERVAL 22 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(23, 11, 45.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY)),
(24, 13, 30.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 13 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY)),
(25, 15, 60.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 50 DAY), DATE_SUB(CURDATE(), INTERVAL 47 DAY)),
(26, 17, 40.00, 'overdue', 'paid', DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 43 DAY));

-- ----------------------------------------------------
-- Update available_quantity for books based on active borrowings
-- ----------------------------------------------------
UPDATE `books` SET `available_quantity` = `quantity` - (
    SELECT COUNT(*) FROM `circulation` 
    WHERE `circulation`.`book_id` = `books`.`id` 
    AND `circulation`.`status` = 'borrowed'
);

-- ======================================================
-- HELPER QUERIES (Commented out - for reference only)
-- ======================================================

-- Get current active borrowings
-- SELECT c.*, b.title, m.full_name, m.member_id, m.section 
-- FROM circulation c
-- JOIN books b ON c.book_id = b.id
-- JOIN members m ON c.member_id = m.id
-- WHERE c.status = 'borrowed'
-- ORDER BY c.due_date ASC;

-- Get overdue books
-- SELECT c.*, b.title, m.full_name, m.member_id, DATEDIFF(CURDATE(), c.due_date) as days_overdue
-- FROM circulation c
-- JOIN books b ON c.book_id = b.id
-- JOIN members m ON c.member_id = m.id
-- WHERE c.status = 'borrowed' AND c.due_date < CURDATE();

-- Get member borrowing history
-- SELECT c.*, b.title, b.author, 
--        CASE WHEN c.return_date > c.due_date THEN DATEDIFF(c.return_date, c.due_date) * 5 ELSE 0 END as fine_amount
-- FROM circulation c
-- JOIN books b ON c.book_id = b.id
-- WHERE c.member_id = 1
-- ORDER BY c.borrow_date DESC;

-- Get most popular books
-- SELECT b.id, b.title, b.author, COUNT(c.id) as borrow_count
-- FROM books b
-- LEFT JOIN circulation c ON b.id = c.book_id
-- GROUP BY b.id
-- ORDER BY borrow_count DESC
-- LIMIT 10;

-- Get statistics
-- SELECT 
--     (SELECT COUNT(*) FROM books) as total_books,
--     (SELECT COUNT(*) FROM members WHERE status = 'active') as active_members,
--     (SELECT COUNT(*) FROM circulation WHERE status = 'borrowed') as active_borrowings,
--     (SELECT COUNT(*) FROM circulation WHERE status = 'borrowed' AND due_date < CURDATE()) as overdue_count,
--     (SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid') as total_unpaid_fines;

-- ======================================================
-- END OF SQL SCRIPT
-- ======================================================