<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$success = $error = '';

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] == 'add') {
                $stmt = $pdo->prepare("INSERT INTO books (isbn, title, author, publisher, year_published, category, quantity, available_quantity, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['isbn'], $_POST['title'], $_POST['author'], $_POST['publisher'], 
                    $_POST['year'], $_POST['category'], $_POST['quantity'], 
                    $_POST['quantity'], $_POST['location']
                ]);
                $success = "Book added successfully!";
            } elseif ($_POST['action'] == 'edit') {
                $stmt = $pdo->prepare("UPDATE books SET isbn=?, title=?, author=?, publisher=?, year_published=?, category=?, quantity=?, location=? WHERE id=?");
                $stmt->execute([
                    $_POST['isbn'], $_POST['title'], $_POST['author'], $_POST['publisher'], 
                    $_POST['year'], $_POST['category'], $_POST['quantity'], 
                    $_POST['location'], $_POST['id']
                ]);
                $success = "Book updated successfully!";
            } elseif ($_POST['action'] == 'delete') {
                $stmt = $pdo->prepare("DELETE FROM books WHERE id=?");
                $stmt->execute([$_POST['id']]);
                $success = "Book deleted successfully!";
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$books = $pdo->query("SELECT * FROM books ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books Management - ENHS Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-book"></i> Book Management</h1>
                <button onclick="showAddForm()" class="btn-primary"><i class="fas fa-plus"></i> Add New Book</button>
            </div>

            <?php if ($success): ?><div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

            <div class="search-bar">
                <i class="fas fa-search" style="position: relative; left: 30px; top: 33px; color: #999;"></i>
                <input type="text" id="searchInput" placeholder="Search books by title, author, ISBN..." onkeyup="searchBooks()" style="padding-left: 40px;">
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ISBN</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Available</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="booksTable">
                        <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?php echo sanitize($book['isbn']); ?></td>
                            <td><?php echo sanitize($book['title']); ?></td>
                            <td><?php echo sanitize($book['author']); ?></td>
                            <td><?php echo sanitize($book['category']); ?></td>
                            <td><?php echo $book['quantity']; ?></td>
                            <td>
                                <span class="<?php echo $book['available_quantity'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $book['available_quantity']; ?>
                                </span>
                            </td>
                            <td><?php echo sanitize($book['location']); ?></td>
                            <td>
                                <button onclick="editBook(<?php echo $book['id']; ?>)" class="btn-edit"><i class="fas fa-edit"></i> Edit</button>
                                <button onclick="deleteBook(<?php echo $book['id']; ?>)" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Book Modal -->
    <div id="bookModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <form id="bookForm" method="POST">
                <input type="hidden" name="action" id="formAction">
                <input type="hidden" name="id" id="bookId">
                <h2 id="modalTitle"><i class="fas fa-book"></i> Add Book</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> ISBN:</label>
                        <input type="text" name="isbn" id="isbn" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Title:</label>
                        <input type="text" name="title" id="title" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Author:</label>
                        <input type="text" name="author" id="author">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Publisher:</label>
                        <input type="text" name="publisher" id="publisher">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Year:</label>
                        <input type="number" name="year" id="year" min="1900" max="2099">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category:</label>
                        <input type="text" name="category" id="category" list="categories">
                        <datalist id="categories">
                            <option value="English">
                            <option value="Mathematics">
                            <option value="Science">
                            <option value="History">
                            <option value="Filipino">
                            <option value="Computer">
                            <option value="MAPEH">
                            <option value="TLE">
                        </datalist>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-copy"></i> Quantity:</label>
                        <input type="number" name="quantity" id="quantity" min="1" value="1">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Location:</label>
                        <input type="text" name="location" id="location" placeholder="e.g., ENG-001">
                    </div>
                </div>

                <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Book</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('bookModal');
        const span = document.getElementsByClassName('close')[0];

        function showAddForm() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Add New Book';
            document.getElementById('formAction').value = 'add';
            document.getElementById('bookForm').reset();
            document.getElementById('bookId').value = '';
            modal.style.display = 'block';
        }

        function editBook(id) {
            fetch('get_book_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data) {
                        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Book';
                        document.getElementById('formAction').value = 'edit';
                        document.getElementById('bookId').value = data.id;
                        document.getElementById('isbn').value = data.isbn;
                        document.getElementById('title').value = data.title;
                        document.getElementById('author').value = data.author || '';
                        document.getElementById('publisher').value = data.publisher || '';
                        document.getElementById('year').value = data.year_published || '';
                        document.getElementById('category').value = data.category || '';
                        document.getElementById('quantity').value = data.quantity;
                        document.getElementById('location').value = data.location || '';
                        modal.style.display = 'block';
                    }
                })
                .catch(err => alert('Error loading book data'));
        }

        function deleteBook(id) {
            if (confirm('Are you sure you want to delete this book?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        function searchBooks() {
            var input = document.getElementById('searchInput');
            var filter = input.value.toUpperCase();
            var table = document.getElementById('booksTable');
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

        span.onclick = function() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) modal.style.display = 'none'; }
    </script>
</body>
</html>