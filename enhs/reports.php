<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Get statistics
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$total_borrowed = $pdo->query("SELECT COUNT(*) FROM circulation WHERE status = 'borrowed'")->fetchColumn();
$total_returned = $pdo->query("SELECT COUNT(*) FROM circulation WHERE status = 'returned'")->fetchColumn();
$total_fines_collected = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'paid'")->fetchColumn();
$total_fines_unpaid = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn();

// Most borrowed books
$popular_books = $pdo->query("SELECT b.id, b.title, b.author, COUNT(c.id) as borrow_count 
                              FROM circulation c 
                              JOIN books b ON c.book_id = b.id 
                              GROUP BY b.id 
                              ORDER BY borrow_count DESC 
                              LIMIT 10")->fetchAll();

// Monthly borrowing statistics (last 6 months)
$monthly_stats = $pdo->query("SELECT DATE_FORMAT(borrow_date, '%Y-%m') as month, COUNT(*) as count 
                              FROM circulation 
                              WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                              GROUP BY DATE_FORMAT(borrow_date, '%Y-%m') 
                              ORDER BY month ASC")->fetchAll();

// Active members
$active_members = $pdo->query("SELECT m.id, m.member_id, m.full_name, COUNT(c.id) as borrow_count 
                               FROM members m 
                               LEFT JOIN circulation c ON m.id = c.member_id 
                               WHERE m.status = 'active' 
                               GROUP BY m.id 
                               ORDER BY borrow_count DESC 
                               LIMIT 10")->fetchAll();

// Category distribution
$categories = $pdo->query("SELECT category, COUNT(*) as count FROM books GROUP BY category ORDER BY count DESC")->fetchAll();

// Member type distribution
$member_types = $pdo->query("SELECT member_type, COUNT(*) as count FROM members GROUP BY member_type")->fetchAll();

// Recent fines
$recent_fines = $pdo->query("SELECT f.*, m.full_name, m.member_id 
                             FROM fines f 
                             JOIN members m ON f.member_id = m.id 
                             ORDER BY f.issued_date DESC 
                             LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - SKSU Library</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>📈 Library Reports & Analytics</h1>
                <button onclick="window.print()" class="btn-primary">🖨️ Print Report</button>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_books; ?></div>
                    <div class="stat-label">Total Books</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_members; ?></div>
                    <div class="stat-label">Total Members</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_borrowed; ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_returned; ?></div>
                    <div class="stat-label">Total Returned</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format($total_fines_collected, 2); ?></div>
                    <div class="stat-label">Fines Collected</div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-value">₱<?php echo number_format($total_fines_unpaid, 2); ?></div>
                    <div class="stat-label">Unpaid Fines</div>
                </div>
            </div>

            <div class="report-grid">
                <div class="report-section">
                    <h2>📊 Monthly Borrowing Trends</h2>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>

                <div class="report-section">
                    <h2>📚 Book Categories</h2>
                    <div class="chart-container pie-chart">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>

                <div class="report-section">
                    <h2>🔥 Most Popular Books</h2>
                    <div class="table-container">
                        <table class="data-table compact">
                            <thead>
                                <tr><th>Rank</th><th>Title</th><th>Author</th><th>Borrows</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($popular_books as $index => $book): ?>
                                <tr>
                                    <td>#<?php echo $index + 1; ?></td>
                                    <td><?php echo sanitize($book['title']); ?></td>
                                    <td><?php echo sanitize($book['author']); ?></td>
                                    <td><strong><?php echo $book['borrow_count']; ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="report-section">
                    <h2>👥 Member Type Distribution</h2>
                    <div class="chart-container pie-chart">
                        <canvas id="memberTypeChart"></canvas>
                    </div>
                </div>

                <div class="report-section">
                    <h2>⭐ Most Active Members</h2>
                    <div class="table-container">
                        <table class="data-table compact">
                            <thead>
                                <tr><th>Member ID</th><th>Name</th><th>Total Borrows</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_members as $member): ?>
                                <tr>
                                    <td><?php echo sanitize($member['member_id']); ?></td>
                                    <td><?php echo sanitize($member['full_name']); ?></td>
                                    <td><strong><?php echo $member['borrow_count'] ?: 0; ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="report-section">
                    <h2>💰 Recent Fines</h2>
                    <div class="table-container">
                        <table class="data-table compact">
                            <thead>
                                <tr><th>Member</th><th>Amount</th><th>Type</th><th>Status</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_fines as $fine): ?>
                                <tr>
                                    <td><?php echo sanitize($fine['full_name']); ?></td>
                                    <td>₱<?php echo number_format($fine['amount'], 2); ?></td>
                                    <td><?php echo ucfirst($fine['fine_type']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $fine['status']; ?>">
                                            <?php echo ucfirst($fine['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $fine['issued_date']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart colors
        const colors = [
            '#3498db', '#e74c3c', '#2ecc71', '#f39c12', '#9b59b6',
            '#1abc9c', '#34495e', '#e67e22', '#95a5a6', '#d35400'
        ];

        // Monthly borrowing chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($s) {
                    return date('M Y', strtotime($s['month'] . '-01'));
                }, $monthly_stats)) . "'"; ?>],
                datasets: [{
                    label: 'Borrowings',
                    data: [<?php echo implode(',', array_map(function($s) { return $s['count']; }, $monthly_stats)); ?>],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

        // Category distribution chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($c) {
                    return $c['category'] ?: 'Uncategorized';
                }, $categories)) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(function($c) { return $c['count']; }, $categories)); ?>],
                    backgroundColor: colors
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        });

        // Member type chart
        const memberTypeCtx = document.getElementById('memberTypeChart').getContext('2d');
        new Chart(memberTypeCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($m) {
                    return ucfirst($m['member_type']);
                }, $member_types)) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(function($m) { return $m['count']; }, $member_types)); ?>],
                    backgroundColor: ['#3498db', '#2ecc71', '#f39c12']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        });
    </script>
</body>
</html>