<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$success = '';

// Handle fine payment
if (isset($_POST['pay_fine'])) {
    $fine_id = $_POST['fine_id'];
    $stmt = $pdo->prepare("UPDATE fines SET status = 'paid', paid_date = CURDATE() WHERE id = ?");
    $stmt->execute([$fine_id]);
    $success = "Fine payment recorded successfully!";
}

// Get all fines with details
$fines = $pdo->query("SELECT f.*, m.full_name, m.member_id, m.email, m.phone,
                      c.borrow_date, c.due_date, c.return_date, b.title as book_title 
                      FROM fines f 
                      JOIN members m ON f.member_id = m.id 
                      LEFT JOIN circulation c ON f.circulation_id = c.id 
                      LEFT JOIN books b ON c.book_id = b.id 
                      ORDER BY f.status DESC, f.issued_date DESC")->fetchAll();

// Get statistics
$unpaid_total = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn();
$paid_total = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'paid'")->fetchColumn();
$unpaid_count = $pdo->query("SELECT COUNT(*) FROM fines WHERE status = 'unpaid'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fine Management - SKSU Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>Fine Management</h1>
            </div>

            <?php if ($success): ?><div class="alert success"><?php echo $success; ?></div><?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card warning">
                    <div class="stat-value">₱<?php echo number_format($unpaid_total, 2); ?></div>
                    <div class="stat-label">Total Unpaid Fines</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">₱<?php echo number_format($paid_total, 2); ?></div>
                    <div class="stat-label">Total Collected</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $unpaid_count; ?></div>
                    <div class="stat-label">Pending Payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($fines); ?></div>
                    <div class="stat-label">Total Fines Issued</div>
                </div>
            </div>

            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search fines by member name or ID..." onkeyup="searchFines()">
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fine ID</th>
                            <th>Member</th>
                            <th>Book</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Issued</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="finesTable">
                        <?php foreach ($fines as $fine): ?>
                        <tr>
                            <td>#<?php echo $fine['id']; ?></td>
                            <td>
                                <strong><?php echo sanitize($fine['full_name']); ?></strong><br>
                                <small><?php echo sanitize($fine['member_id']); ?></small>
                            </td>
                            <td><?php echo sanitize($fine['book_title']) ?: 'N/A'; ?></td>
                            <td><strong>₱<?php echo number_format($fine['amount'], 2); ?></strong></td>
                            <td><?php echo ucfirst($fine['fine_type']); ?></td>
                            <td><?php echo $fine['issued_date']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $fine['status']; ?>">
                                    <?php echo ucfirst($fine['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($fine['status'] == 'unpaid'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="fine_id" value="<?php echo $fine['id']; ?>">
                                        <button type="submit" name="pay_fine" class="btn-success">Pay</button>
                                    </form>
                                <?php else: ?>
                                    <span class="paid-label">Paid <?php echo $fine['paid_date']; ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function searchFines() {
            var input = document.getElementById('searchInput');
            var filter = input.value.toUpperCase();
            var table = document.getElementById('finesTable');
            var tr = table.getElementsByTagName('tr');

            for (var i = 0; i < tr.length; i++) {
                var tds = tr[i].getElementsByTagName('td');
                var found = false;
                for (var j = 0; j < tds.length - 1; j++) {
                    if (tds[j] && tds[j].textContent.toUpperCase().indexOf(filter) > -1) {
                        found = true; break;
                    }
                }
                tr[i].style.display = found ? '' : 'none';
            }
        }
    </script>
</body>
</html>