<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$books_results = [];
$members_results = [];
$search_term = '';

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    $search_param = '%' . $search_term . '%';

    // Search books
    $stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? OR category LIKE ? OR location LIKE ? ORDER BY title");
    $stmt->execute([$search_param, $search_param, $search_param, $search_param, $search_param]);
    $books_results = $stmt->fetchAll();

    // Search members
    $stmt = $pdo->prepare("SELECT * FROM members WHERE full_name LIKE ? OR member_id LIKE ? OR email LIKE ? OR department LIKE ? OR phone LIKE ? ORDER BY full_name");
    $stmt->execute([$search_param, $search_param, $search_param, $search_param, $search_param]);
    $members_results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - SKSU Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>🔍 Library Search</h1>
            </div>

            <div class="search-container">
                <form method="GET" action="" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="Search for books, members, authors, ISBN..." 
                               value="<?php echo sanitize($search_term); ?>" required autofocus>
                        <button type="submit" class="btn-primary">Search</button>
                        <?php if ($search_term): ?>
                        <a href="search.php" class="btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if ($search_term != ''): ?>
                <div class="search-results">
                    <div class="results-section">
                        <div class="section-header">
                            <h2>📚 Books Found: <?php echo count($books_results); ?></h2>
                        </div>
                        <?php if (count($books_results) > 0): ?>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>ISBN</th>
                                            <th>Title</th>
                                            <th>Author</th>
                                            <th>Category</th>
                                            <th>Available</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($books_results as $book): ?>
                                        <tr>
                                            <td><?php echo sanitize($book['isbn']); ?></td>
                                            <td><strong><?php echo sanitize($book['title']); ?></strong></td>
                                            <td><?php echo sanitize($book['author']); ?></td>
                                            <td><?php echo sanitize($book['category']); ?></td>
                                            <td><?php echo $book['available_quantity'] . ' / ' . $book['quantity']; ?></td>
                                            <td><?php echo sanitize($book['location']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $book['available_quantity'] > 0 ? 'available' : 'borrowed'; ?>">
                                                    <?php echo $book['available_quantity'] > 0 ? 'Available' : 'Out of Stock'; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">No books found matching "<?php echo sanitize($search_term); ?>"</div>
                        <?php endif; ?>
                    </div>

                    <div class="results-section">
                        <div class="section-header">
                            <h2>👥 Members Found: <?php echo count($members_results); ?></h2>
                        </div>
                        <?php if (count($members_results) > 0): ?>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Member ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Type</th>
                                            <th>Department</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($members_results as $member): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize($member['member_id']); ?></strong></td>
                                            <td><?php echo sanitize($member['full_name']); ?></td>
                                            <td><?php echo sanitize($member['email']); ?></td>
                                            <td><?php echo sanitize($member['phone']); ?></td>
                                            <td><?php echo ucfirst($member['member_type']); ?></td>
                                            <td><?php echo sanitize($member['department']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $member['status']; ?>">
                                                    <?php echo ucfirst($member['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">No members found matching "<?php echo sanitize($search_term); ?>"</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="search-tips">
                    <h3>Search Tips</h3>
                    <ul>
                        <li>Search for books by title, author, ISBN, category, or shelf location</li>
                        <li>Search for members by name, ID, email, department, or phone number</li>
                        <li>Results will show both books and members matching your query</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>