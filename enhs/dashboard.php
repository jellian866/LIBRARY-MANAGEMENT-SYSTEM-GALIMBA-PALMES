<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Get statistics
$totalBooks = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalMembers = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$activeBorrowings = $pdo->query("SELECT COUNT(*) FROM circulation WHERE status = 'borrowed'")->fetchColumn();
$overdueBooks = $pdo->query("SELECT COUNT(*) FROM circulation WHERE status = 'borrowed' AND due_date < CURDATE()")->fetchColumn();
$totalFines = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn();

// Recent activity
$recentBorrowings = $pdo->query("SELECT c.*, b.title as book_title, m.full_name as member_name 
                                 FROM circulation c 
                                 JOIN books b ON c.book_id = b.id 
                                 JOIN members m ON c.member_id = m.id 
                                 ORDER BY c.borrow_date DESC LIMIT 5")->fetchAll();

// Books low in stock
$lowStock = $pdo->query("SELECT * FROM books WHERE available_quantity = 0 ORDER BY title LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ENHS Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-greeting"></i> Welcome, <?php echo sanitize($_SESSION['full_name']); ?>!</h1>
                <div class="user-info">
                    <span class="role-badge"><i class="fas fa-user-shield"></i> <?php echo ucfirst($_SESSION['user_type']); ?></span>
                    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-value"><?php echo $totalBooks; ?></div>
                    <div class="stat-label"><a href="books.php">Total Books</a></div>
                </div>
                <div class="stat-card"> 
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?php echo $totalMembers; ?></div>
                    <div class="stat-label"><a href="members.php">Active Members</a></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exchange-alt"></i></div>
                    <div class="stat-value"><?php echo $activeBorrowings; ?></div>
                    <div class="stat-label"><a href="circulation.php">Active Borrowings</a></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-value"><?php echo $overdueBooks; ?></div>
                    <div class="stat-label"><a href="fines.php">Overdue Books</a></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-value">₱<?php echo number_format($totalFines, 2); ?></div>
                    <div class="stat-label">Unpaid Fines</div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-section">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    <div class="action-buttons">
                        <a href="circulation.php" class="action-btn primary"><i class="fas fa-book-open"></i> Borrow Book</a>
                        <a href="circulation.php" class="action-btn success"><i class="fas fa-undo-alt"></i> Return Book</a>
                        <a href="books.php" class="action-btn"><i class="fas fa-book"></i> Manage Books</a>
                        <a href="members.php" class="action-btn"><i class="fas fa-users"></i> Manage Members</a>
                        <a href="fines.php" class="action-btn warning"><i class="fas fa-coins"></i> Manage Fines</a>
                        <a href="reports.php" class="action-btn"><i class="fas fa-chart-line"></i> Reports</a>
                    </div>
                </div>

                <div class="dashboard-section">
                    <h2><i class="fas fa-history"></i> Recent Borrowings</h2>
                    <?php if (count($recentBorrowings) > 0): ?>
                    <div class="table-container">
                        <table class="data-table compact">
                            <thead>
                                <tr><th>Book</th><th>Member</th><th>Due Date</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBorrowings as $row): ?>
                                <tr>
                                    <td><?php echo sanitize($row['book_title']); ?></td>
                                    <td><?php echo sanitize($row['member_name']); ?></td>
                                    <td class="<?php echo (strtotime($row['due_date']) < time() && $row['status'] == 'borrowed') ? 'overdue' : ''; ?>">
                                        <?php echo $row['due_date']; ?>
                                    </td>
                                    <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="empty-state"><i class="fas fa-inbox"></i> No recent borrowings</p>
                    <?php endif; ?>
                </div>

                <?php if (count($lowStock) > 0): ?>
                <div class="dashboard-section warning">
                    <h2><i class="fas fa-exclamation-circle"></i> Out of Stock Books</h2>
                    <div class="table-container">
                        <table class="data-table compact">
                            <thead>
                                <tr><th>Title</th><th>Author</th><th>Category</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStock as $book): ?>
                                <tr>
                                    <td><?php echo sanitize($book['title']); ?></td>
                                    <td><?php echo sanitize($book['author']); ?></td>
                                    <td><?php echo sanitize($book['category']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>