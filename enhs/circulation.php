<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$success = $error = '';

// Handle Borrow
if (isset($_POST['borrow'])) {
    $book_id = trim($_POST['book_id']);
    $member_id = trim($_POST['member_id']);

    // Validate member
    $memberStmt = $pdo->prepare("SELECT id, full_name, status FROM members WHERE member_id = ? AND status = 'active'");
    $memberStmt->execute([$member_id]);
    $member = $memberStmt->fetch();

    if (!$member) {
        $error = "Member not found or inactive!";
    } else {
        // Validate book
        $bookStmt = $pdo->prepare("SELECT id, title, available_quantity FROM books WHERE (id = ? OR isbn = ?) AND available_quantity > 0");
        $bookStmt->execute([$book_id, $book_id]);
        $book = $bookStmt->fetch();

        if (!$book) {
            $error = "Book not found or no copies available!";
        } else {
            // Check if member already borrowed this book
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM circulation WHERE book_id = ? AND member_id = ? AND status = 'borrowed'");
            $checkStmt->execute([$book['id'], $member['id']]);
            if ($checkStmt->fetchColumn() > 0) {
                $error = "Member already has this book borrowed!";
            } else {
                $borrow_date = date('Y-m-d');
                $due_date = date('Y-m-d', strtotime('+14 days'));

                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO circulation (book_id, member_id, user_id, borrow_date, due_date, status) VALUES (?, ?, ?, ?, ?, 'borrowed')");
                    $stmt->execute([$book['id'], $member['id'], $_SESSION['user_id'], $borrow_date, $due_date]);

                    $stmt = $pdo->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ?");
                    $stmt->execute([$book['id']]);

                    $pdo->commit();
                    $success = "Book '{$book['title']}' borrowed successfully by {$member['full_name']}!";
                } catch(Exception $e) {
                    $pdo->rollBack();
                    $error = "Error borrowing book: " . $e->getMessage();
                }
            }
        }
    }
}

// Handle Return
if (isset($_POST['return'])) {
    $circulation_id = $_POST['circulation_id'];
    $return_date = date('Y-m-d');

    $circulation = $pdo->prepare("SELECT c.*, b.title, m.full_name, b.id as book_id 
                                  FROM circulation c 
                                  JOIN books b ON c.book_id = b.id 
                                  JOIN members m ON c.member_id = m.id 
                                  WHERE c.id = ? AND c.status = 'borrowed'");
    $circulation->execute([$circulation_id]);
    $circData = $circulation->fetch();

    if (!$circData) {
        $error = "Borrowing record not found or already returned!";
    } else {
        $pdo->beginTransaction();
        try {
            // Calculate fine if overdue
            $due_date = new DateTime($circData['due_date']);
            $return = new DateTime($return_date);
            if ($return > $due_date) {
                $days_late = $due_date->diff($return)->days;
                $fine_amount = $days_late * 5; // ₱5 per day

                if ($fine_amount > 0) {
                    $fine_stmt = $pdo->prepare("INSERT INTO fines (circulation_id, member_id, amount, fine_type, status, issued_date) VALUES (?, ?, ?, 'overdue', 'unpaid', ?)");
                    $fine_stmt->execute([$circulation_id, $circData['member_id'], $fine_amount, $return_date]);
                }
            }

            $stmt = $pdo->prepare("UPDATE circulation SET return_date = ?, status = 'returned' WHERE id = ?");
            $stmt->execute([$return_date, $circulation_id]);

            $stmt = $pdo->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?");
            $stmt->execute([$circData['book_id']]);

            $pdo->commit();
            $success = "Book '{$circData['title']}' returned successfully by {$circData['full_name']}!";
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Error returning book: " . $e->getMessage();
        }
    }
}

// Get active borrowings
$borrowings = $pdo->query("SELECT c.*, b.title as book_title, m.full_name as member_name, m.member_id 
                           FROM circulation c 
                           JOIN books b ON c.book_id = b.id 
                           JOIN members m ON c.member_id = m.id 
                           WHERE c.status = 'borrowed' 
                           ORDER BY c.due_date ASC")->fetchAll();

// Get overdue borrowings count
$overdueCount = $pdo->query("SELECT COUNT(*) FROM circulation WHERE status = 'borrowed' AND due_date < CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Circulation - SKSU Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>Circulation Management</h1>
                <?php if ($overdueCount > 0): ?>
                <span class="badge danger"><?php echo $overdueCount; ?> Overdue</span>
                <?php endif; ?>
            </div>

            <?php if ($success): ?><div class="alert success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>

            <div class="circulation-forms">
                <div class="borrow-form card">
                    <h2>📖 Borrow Book</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Member ID:</label>
                            <input type="text" name="member_id" id="memberSearch" placeholder="Enter Member ID (e.g., 2024-001)" required autocomplete="off">
                            <div id="memberInfo" class="lookup-result"></div>
                        </div>

                        <div class="form-group">
                            <label>Book ID or ISBN:</label>
                            <input type="text" name="book_id" id="bookSearch" placeholder="Enter Book ID or ISBN" required autocomplete="off">
                            <div id="bookInfo" class="lookup-result"></div>
                        </div>

                        <button type="submit" name="borrow" class="btn-primary">Borrow Book</button>
                    </form>
                </div>

                <div class="return-form card">
                    <h2>↩️ Return Book</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Borrowing ID:</label>
                            <input type="number" name="circulation_id" placeholder="Enter Borrowing ID from table below" required>
                        </div>
                        <button type="submit" name="return" class="btn-success">Return Book</button>
                    </form>
                </div>
            </div>

            <div class="active-borrowings card">
                <h2>Active Borrowings</h2>
                <?php if (count($borrowings) > 0): ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Borrow ID</th>
                                <th>Member</th>
                                <th>Book Title</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Days Left</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowings as $borrow): 
                                $daysLeft = ceil((strtotime($borrow['due_date']) - time()) / 86400);
                                $isOverdue = $daysLeft < 0;
                            ?>
                            <tr class="<?php echo $isOverdue ? 'row-overdue' : ''; ?>">
                                <td><strong>#<?php echo $borrow['id']; ?></strong></td>
                                <td><?php echo sanitize($borrow['member_name']) . ' <small>(' . sanitize($borrow['member_id']) . ')</small>'; ?></td>
                                <td><?php echo sanitize($borrow['book_title']); ?></td>
                                <td><?php echo $borrow['borrow_date']; ?></td>
                                <td class="<?php echo $isOverdue ? 'overdue' : ''; ?>">
                                    <?php echo $borrow['due_date']; ?>
                                </td>
                                <td class="<?php echo $isOverdue ? 'overdue' : 'text-success'; ?>">
                                    <?php echo $isOverdue ? abs($daysLeft) . ' days overdue' : $daysLeft . ' days left'; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $borrow['status']; ?>">
                                        <?php echo ucfirst($borrow['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="empty-state">No active borrowings</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let memberSearchTimeout, bookSearchTimeout;

        document.getElementById('memberSearch').addEventListener('input', function() {
            clearTimeout(memberSearchTimeout);
            var memberId = this.value.trim();
            var infoDiv = document.getElementById('memberInfo');

            if (memberId.length < 2) {
                infoDiv.innerHTML = '';
                return;
            }

            memberSearchTimeout = setTimeout(function() {
                fetch('get_member.php?id=' + encodeURIComponent(memberId))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            infoDiv.innerHTML = '<div class="lookup-success">✓ Found: <strong>' + data.name + '</strong> (' + data.type + ')</div>';
                        } else {
                            infoDiv.innerHTML = '<div class="lookup-error">✗ ' + (data.message || 'Member not found') + '</div>';
                        }
                    })
                    .catch(() => {
                        infoDiv.innerHTML = '<div class="lookup-error">✗ Error looking up member</div>';
                    });
            }, 300);
        });

        document.getElementById('bookSearch').addEventListener('input', function() {
            clearTimeout(bookSearchTimeout);
            var bookId = this.value.trim();
            var infoDiv = document.getElementById('bookInfo');

            if (bookId.length < 2) {
                infoDiv.innerHTML = '';
                return;
            }

            bookSearchTimeout = setTimeout(function() {
                fetch('get_book.php?id=' + encodeURIComponent(bookId))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            infoDiv.innerHTML = '<div class="lookup-success">✓ Found: <strong>' + data.title + '</strong> (Available: ' + data.available + ')</div>';
                        } else {
                            infoDiv.innerHTML = '<div class="lookup-error">✗ ' + (data.message || 'Book not found') + '</div>';
                        }
                    })
                    .catch(() => {
                        infoDiv.innerHTML = '<div class="lookup-error">✗ Error looking up book</div>';
                    });
            }, 300);
        });
    </script>
</body>
</html>