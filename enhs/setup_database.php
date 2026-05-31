<?php
// Database configuration
$host = 'localhost';
$dbname = 'enhs_library';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE $dbname");

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        full_name VARCHAR(100) NOT NULL,
        user_type ENUM('admin', 'librarian', 'staff') DEFAULT 'staff',
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Create books table
    $pdo->exec("CREATE TABLE IF NOT EXISTS books (
        id INT PRIMARY KEY AUTO_INCREMENT,
        isbn VARCHAR(20) UNIQUE,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(100),
        publisher VARCHAR(100),
        year_published YEAR,
        category VARCHAR(50),
        quantity INT DEFAULT 1,
        available_quantity INT DEFAULT 1,
        location VARCHAR(50),
        status ENUM('available', 'borrowed', 'damaged', 'lost') DEFAULT 'available',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Create members table
    $pdo->exec("CREATE TABLE IF NOT EXISTS members (
        id INT PRIMARY KEY AUTO_INCREMENT,
        member_id VARCHAR(20) UNIQUE NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(15),
        address TEXT,
        member_type ENUM('student', 'faculty', 'staff') DEFAULT 'student',
        grade_level VARCHAR(20),
        section VARCHAR(50),
        status ENUM('active', 'suspended', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Create circulation table
    $pdo->exec("CREATE TABLE IF NOT EXISTS circulation (
        id INT PRIMARY KEY AUTO_INCREMENT,
        book_id INT,
        member_id INT,
        user_id INT,
        borrow_date DATE NOT NULL,
        due_date DATE NOT NULL,
        return_date DATE,
        status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
        renewal_count INT DEFAULT 0,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Create fines table
    $pdo->exec("CREATE TABLE IF NOT EXISTS fines (
        id INT PRIMARY KEY AUTO_INCREMENT,
        circulation_id INT,
        member_id INT,
        amount DECIMAL(10,2),
        fine_type ENUM('overdue', 'damage', 'lost') DEFAULT 'overdue',
        status ENUM('unpaid', 'paid') DEFAULT 'unpaid',
        issued_date DATE,
        paid_date DATE,
        FOREIGN KEY (circulation_id) REFERENCES circulation(id) ON DELETE CASCADE,
        FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
    )");

    // Check if admin exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    $adminExists = $stmt->fetchColumn();

    if (!$adminExists) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, user_type, status) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', $hashed_password, 'admin@enhs.edu.ph', 'System Administrator', 'admin', 'active']);
        echo "Admin user created successfully!<br>";
    } else {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->execute([$hashed_password]);
        echo "Admin password updated successfully!<br>";
    }

    // Insert sample books if empty
    $bookCount = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
    if ($bookCount == 0) {
        $stmt = $pdo->prepare("INSERT INTO books (isbn, title, author, publisher, year_published, category, quantity, available_quantity, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['978-971-06-9380-1', 'English Communication Arts and Skills', 'Milagros G. Lapid', 'Phoenix Publishing', 2020, 'English', 5, 5, 'ENG-001']);
        $stmt->execute(['978-971-07-4278-3', 'Science in Today\'s World', 'Evelyn T. Sarte', 'SIBS Publishing', 2021, 'Science', 4, 4, 'SCI-001']);
        $stmt->execute(['978-621-8035-51-1', 'Mathematics for the 21st Century', 'Ferdinand C. Pascual', 'Vibal Group', 2022, 'Mathematics', 5, 5, 'MATH-001']);
        $stmt->execute(['978-971-07-4356-8', 'Philippine History and Government', 'Gregorio F. Zaide', 'SIBS Publishing', 2020, 'History', 3, 3, 'HIST-001']);
        $stmt->execute(['978-621-8035-85-6', 'Introduction to Computer Science', 'Jose M. Santos', 'Vibal Group', 2023, 'Computer', 4, 4, 'COMP-001']);
        $stmt->execute(['978-971-06-9390-0', 'Understanding the Self', 'Myla M. Arcinas', 'Phoenix Publishing', 2021, 'Social Science', 3, 3, 'SOC-001']);
        echo "Sample books added!<br>";
    }

    // Insert sample members if empty
    $memberCount = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
    if ($memberCount == 0) {
        $stmt = $pdo->prepare("INSERT INTO members (member_id, full_name, email, phone, member_type, grade_level, section, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['2024-001', 'Juan Dela Cruz', 'juan.delacruz@enhs.edu.ph', '09123456789', 'student', 'Grade 11', 'STEM A', 'active']);
        $stmt->execute(['2024-002', 'Maria Santos', 'maria.santos@enhs.edu.ph', '09234567890', 'student', 'Grade 11', 'STEM B', 'active']);
        $stmt->execute(['2024-003', 'Jose Rizal', 'jose.rizal@enhs.edu.ph', '09345678901', 'student', 'Grade 12', 'ABM', 'active']);
        $stmt->execute(['FAC-001', 'Dr. Emilia Garcia', 'emilia.garcia@enhs.edu.ph', '09456789012', 'faculty', NULL, 'English Department', 'active']);
        $stmt->execute(['FAC-002', 'Prof. Ricardo Cruz', 'ricardo.cruz@enhs.edu.ph', '09567890123', 'faculty', NULL, 'Mathematics Department', 'active']);
        $stmt->execute(['STF-001', 'Ana Reyes', 'ana.reyes@enhs.edu.ph', '09678901234', 'staff', NULL, 'Library', 'active']);
        echo "Sample members added!<br>";
    }

    echo "<h2>Database Setup Complete!</h2>";
    echo "<p>Esperanza National High School Library System is ready!</p>";
    echo "<p>You can now login with:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> admin123</li>";
    echo "</ul>";
    echo "<a href='index.php' style='display:inline-block;padding:10px 20px;background:#2c3e50;color:white;text-decoration:none;border-radius:5px;'>Go to Login Page</a>";

} catch(PDOException $e) {
    die("Setup Error: " . $e->getMessage());
}
?>