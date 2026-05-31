<?php
require_once 'config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('dashboard.php');
}

$success = $error = '';

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] == 'add') {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, user_type, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['username'], $hashed_password, $_POST['email'], 
                    $_POST['full_name'], $_POST['user_type'], $_POST['status']
                ]);
                $success = "User added successfully!";
            } elseif ($_POST['action'] == 'edit') {
                if (!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET username=?, password=?, email=?, full_name=?, user_type=?, status=? WHERE id=?");
                    $stmt->execute([
                        $_POST['username'], $hashed_password, $_POST['email'], 
                        $_POST['full_name'], $_POST['user_type'], $_POST['status'], $_POST['id']
                    ]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, full_name=?, user_type=?, status=? WHERE id=?");
                    $stmt->execute([
                        $_POST['username'], $_POST['email'], $_POST['full_name'], 
                        $_POST['user_type'], $_POST['status'], $_POST['id']
                    ]);
                }
                $success = "User updated successfully!";
            } elseif ($_POST['action'] == 'delete') {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND user_type != 'admin'");
                $stmt->execute([$_POST['id']]);
                if ($stmt->rowCount() > 0) {
                    $success = "User deleted successfully!";
                } else {
                    $error = "Cannot delete admin user or user not found!";
                }
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - SKSU Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>User Management</h1>
                <button onclick="showAddForm()" class="btn-primary">+ Add New User</button>
            </div>

            <?php if ($success): ?><div class="alert success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>User Type</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo sanitize($user['username']); ?></strong></td>
                            <td><?php echo sanitize($user['full_name']); ?></td>
                            <td><?php echo sanitize($user['email']); ?></td>
                            <td><?php echo ucfirst($user['user_type']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button onclick="editUser(<?php echo $user['id']; ?>)" class="btn-edit">Edit</button>
                                <?php if ($user['user_type'] != 'admin'): ?>
                                    <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="btn-delete">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <form id="userForm" method="POST">
                <input type="hidden" name="action" id="formAction">
                <input type="hidden" name="id" id="userId">
                <h2 id="modalTitle">Add User</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label>Username:</label>
                        <input type="text" name="username" id="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" id="password">
                        <small id="passwordHint" style="display:none; color:#666;">Leave blank to keep current password</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" id="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" id="email">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>User Type:</label>
                        <select name="user_type" id="user_type">
                            <option value="admin">Admin</option>
                            <option value="librarian">Librarian</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="status" id="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Save User</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('userModal');
        const span = document.getElementsByClassName('close')[0];

        function showAddForm() {
            document.getElementById('modalTitle').innerText = 'Add New User';
            document.getElementById('formAction').value = 'add';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('password').required = true;
            document.getElementById('passwordHint').style.display = 'none';
            modal.style.display = 'block';
        }

        function editUser(id) {
            fetch('get_user_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data && !data.error) {
                        document.getElementById('modalTitle').innerText = 'Edit User';
                        document.getElementById('formAction').value = 'edit';
                        document.getElementById('userId').value = data.id;
                        document.getElementById('username').value = data.username;
                        document.getElementById('full_name').value = data.full_name;
                        document.getElementById('email').value = data.email || '';
                        document.getElementById('user_type').value = data.user_type;
                        document.getElementById('status').value = data.status;
                        document.getElementById('password').required = false;
                        document.getElementById('passwordHint').style.display = 'block';
                        modal.style.display = 'block';
                    } else {
                        alert('User not found');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Error loading user data');
                });
        }

        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        span.onclick = function() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) modal.style.display = 'none'; }
    </script>
</body>
</html>