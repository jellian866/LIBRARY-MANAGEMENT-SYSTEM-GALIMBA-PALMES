<div class="sidebar">
    <div class="logo">
        <i class="fas fa-school logo-icon"></i>
        <h3>ENHS Library</h3>
        <small>Management System</small>
    </div>
    <nav>
        <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line nav-icon"></i> Dashboard
        </a>
        <a href="books.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'books.php' ? 'active' : ''; ?>">
            <i class="fas fa-book nav-icon"></i> Books
        </a>
        <a href="members.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'members.php' ? 'active' : ''; ?>">
            <i class="fas fa-users nav-icon"></i> Members
        </a>
        <a href="circulation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'circulation.php' ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt nav-icon"></i> Circulation
        </a>
        <a href="fines.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'fines.php' ? 'active' : ''; ?>">
            <i class="fas fa-coins nav-icon"></i> Fines
        </a>
        <a href="search.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : ''; ?>">
            <i class="fas fa-search nav-icon"></i> Search
        </a>
        <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar nav-icon"></i> Reports
        </a>
        <?php if (hasRole('admin')): ?>
        <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-cog nav-icon"></i> User Management
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <small><i class="far fa-copyright"></i> 2026 ENHS Library</small>
    </div>
</div>