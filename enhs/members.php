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
                // Check if member_id already exists
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE member_id = ?");
                $checkStmt->execute([$_POST['member_id']]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Member ID already exists!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO members (member_id, full_name, email, phone, address, member_type, grade_level, section, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['member_id'], 
                        $_POST['full_name'], 
                        $_POST['email'], 
                        $_POST['phone'], 
                        $_POST['address'], 
                        $_POST['member_type'], 
                        $_POST['grade_level'],
                        $_POST['section'],
                        'active'
                    ]);
                    $success = "Member added successfully!";
                }
            } elseif ($_POST['action'] == 'edit') {
                $stmt = $pdo->prepare("UPDATE members SET member_id=?, full_name=?, email=?, phone=?, address=?, member_type=?, grade_level=?, section=?, status=? WHERE id=?");
                $stmt->execute([
                    $_POST['member_id'], 
                    $_POST['full_name'], 
                    $_POST['email'], 
                    $_POST['phone'], 
                    $_POST['address'], 
                    $_POST['member_type'], 
                    $_POST['grade_level'],
                    $_POST['section'],
                    $_POST['status'], 
                    $_POST['id']
                ]);
                $success = "Member updated successfully!";
            } elseif ($_POST['action'] == 'delete') {
                // Check if member has active borrowings
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM circulation WHERE member_id = ? AND status = 'borrowed'");
                $checkStmt->execute([$_POST['id']]);
                if ($checkStmt->fetchColumn() > 0) {
                    $error = "Cannot delete member with active borrowings!";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM members WHERE id=?");
                    $stmt->execute([$_POST['id']]);
                    $success = "Member deleted successfully!";
                }
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

$members = $pdo->query("SELECT * FROM members ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members Management - ENHS Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-users"></i> Member Management</h1>
                <button onclick="showAddForm()" class="btn-primary"><i class="fas fa-plus"></i> Add New Member</button>
            </div>

            <?php if ($success): ?><div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search members by name or ID..." onkeyup="searchMembers()">
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Member ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Grade Level & Section</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="membersTable">
                        <?php foreach ($members as $member): ?>
                        <tr>
                            <td><strong><?php echo sanitize($member['member_id']); ?></strong></td>
                            <td><?php echo sanitize($member['full_name']); ?></td>
                            <td><?php echo sanitize($member['email']); ?></td>
                            <td>
                                <span class="member-type-badge">
                                    <i class="fas <?php echo $member['member_type'] == 'student' ? 'fa-user-graduate' : ($member['member_type'] == 'faculty' ? 'fa-chalkboard-user' : 'fa-user-tie'); ?>"></i>
                                    <?php echo ucfirst($member['member_type']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                echo sanitize($member['grade_level']) . ' - ' . sanitize($member['section']);
                                ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $member['status']; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button onclick="editMember(<?php echo $member['id']; ?>)" class="btn-edit"><i class="fas fa-edit"></i> Edit</button>
                                <button onclick="deleteMember(<?php echo $member['id']; ?>)" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Member Modal -->
    <div id="memberModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <form id="memberForm" method="POST">
                <input type="hidden" name="action" id="formAction">
                <input type="hidden" name="id" id="memberId">
                <h2 id="modalTitle"><i class="fas fa-user-plus"></i> Add Member</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Member ID:</label>
                        <input type="text" name="member_id" id="member_id" required placeholder="e.g., 2024-001 or FAC-001">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name:</label>
                        <input type="text" name="full_name" id="full_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email:</label>
                        <input type="email" name="email" id="email" placeholder="member@enhs.edu.ph">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone:</label>
                        <input type="text" name="phone" id="phone" placeholder="09XXXXXXXXX">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-home"></i> Address:</label>
                    <textarea name="address" id="address" rows="2" placeholder="Enter complete address"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Member Type:</label>
                        <select name="member_type" id="member_type">
                            <option value="student">Student</option>
                            <option value="faculty">Faculty</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Grade Level:</label>
                        <select name="grade_level" id="grade_level">
                            <option value="Grade 7">Grade 7</option>
                            <option value="Grade 8">Grade 8</option>
                            <option value="Grade 9">Grade 9</option>
                            <option value="Grade 10">Grade 10</option>
                            <option value="Grade 11">Grade 11</option>
                            <option value="Grade 12">Grade 12</option>
                            <option value="N/A">N/A (Faculty/Staff)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-chalkboard"></i> Section / Department:</label>
                    <input type="text" name="section" id="section" list="sections" placeholder="For Students: Section | For Faculty/Staff: Department">
                    <datalist id="sections">
                        <!-- Student Sections -->
                        <option value="STEM A">
                        <option value="STEM B">
                        <option value="ABM">
                        <option value="HUMSS">
                        <option value="GAS">
                        <option value="TVL-ICT">
                        <option value="TVL-HE">
                        <option value="TVL-IA">
                        <!-- Faculty/Staff Departments -->
                        <option value="English Department">
                        <option value="Mathematics Department">
                        <option value="Science Department">
                        <option value="Filipino Department">
                        <option value="MAPEH Department">
                        <option value="TLE Department">
                        <option value="Computer Department">
                        <option value="Library">
                        <option value="Registrar">
                        <option value="Administration">
                    </datalist>
                </div>

                <div class="form-group" id="statusGroup" style="display:none;">
                    <label><i class="fas fa-toggle-on"></i> Status:</label>
                    <select name="status" id="status">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Member</button>
            </form>
        </div>
    </div>

    <style>
        .member-type-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .member-type-badge i {
            font-size: 12px;
        }
        .search-bar {
            position: relative;
            margin-bottom: 25px;
        }
        .search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            z-index: 1;
        }
        .search-bar input {
            width: 100%;
            padding: 12px 16px 12px 40px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 15px;
        }
    </style>

    <script>
        const modal = document.getElementById('memberModal');
        const span = document.getElementsByClassName('close')[0];

        function showAddForm() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Member';
            document.getElementById('formAction').value = 'add';
            document.getElementById('memberForm').reset();
            document.getElementById('memberId').value = '';
            document.getElementById('statusGroup').style.display = 'none';
            modal.style.display = 'block';
        }

        function editMember(id) {
            fetch('get_member_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data && !data.error) {
                        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-edit"></i> Edit Member';
                        document.getElementById('formAction').value = 'edit';
                        document.getElementById('memberId').value = data.id;
                        document.getElementById('member_id').value = data.member_id;
                        document.getElementById('full_name').value = data.full_name;
                        document.getElementById('email').value = data.email || '';
                        document.getElementById('phone').value = data.phone || '';
                        document.getElementById('address').value = data.address || '';
                        document.getElementById('member_type').value = data.member_type;
                        document.getElementById('grade_level').value = data.grade_level || 'Grade 11';
                        document.getElementById('section').value = data.section || '';
                        document.getElementById('status').value = data.status;
                        document.getElementById('statusGroup').style.display = 'block';
                        modal.style.display = 'block';
                    } else {
                        alert('Member not found');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Error loading member data');
                });
        }

        function deleteMember(id) {
            if (confirm('Are you sure you want to delete this member?\n\n⚠️ Warning: Members with active borrowings cannot be deleted.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        function searchMembers() {
            var input = document.getElementById('searchInput');
            var filter = input.value.toUpperCase();
            var table = document.getElementById('membersTable');
            var tr = table.getElementsByTagName('tr');

            for (var i = 0; i < tr.length; i++) {
                var tds = tr[i].getElementsByTagName('td');
                var found = false;
                for (var j = 0; j < tds.length - 1; j++) {
                    if (tds[j] && tds[j].textContent.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
                tr[i].style.display = found ? '' : 'none';
            }
        }

        // Close modal when clicking X or outside
        span.onclick = function() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) modal.style.display = 'none'; }
    </script>
</body>
</html>