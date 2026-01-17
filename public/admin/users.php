<?php
/**
 * User Management - List All Users
 * Administrative portal for managing system users
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$user = Auth::user();
$userModel = new User();
$db = Database::getInstance();

// Get all users with additional statistics
$users = $db->fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM attendance_records ar WHERE ar.tutor_id = u.user_id) as attendance_count
     FROM users u
     ORDER BY u.created_at DESC"
);

// Calculate statistics
$totalUsers = count($users);
$adminCount = 0;
$tutorCount = 0;
$activeCount = 0;

foreach ($users as $u) {
    if ($u['role'] === 'administrator') $adminCount++;
    if ($u['role'] === 'tutor') $tutorCount++;
    if ($u['status'] === 'active') $activeCount++;
}

$successMessage = success();
$errorMessage = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
clearFlashData();

$pageTitle = 'User Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../app/views/components/admin-sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Top Navigation Area -->
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-users-cog"></i>
                        User Management
                    </h1>
                    <p class="page-subtitle">Manage system administrators and tutors</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/users/create.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add New User
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-row">
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= $totalUsers ?></div>
                        <div class="stat-card-label">Total Users</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-error">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= $adminCount ?></div>
                        <div class="stat-card-label">Administrators</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= $tutorCount ?></div>
                        <div class="stat-card-label">Tutors</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= $activeCount ?></div>
                        <div class="stat-card-label">Active</div>
                    </div>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($successMessage) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($errorMessage) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

            <!-- Users Table -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-search">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" 
                               class="form-input" 
                               placeholder="Search by name, email, or role..." 
                               id="searchInput"
                               autocomplete="off">
                    </div>
                    <div class="table-filters">
                        <button class="filter-pill filter-active" data-filter="all">
                            <i class="fas fa-list"></i> All
                            <span class="filter-count"><?= $totalUsers ?></span>
                        </button>
                        <button class="filter-pill" data-filter="administrator">
                            <i class="fas fa-user-shield"></i> Admins
                            <span class="filter-count"><?= $adminCount ?></span>
                        </button>
                        <button class="filter-pill" data-filter="tutor">
                            <i class="fas fa-chalkboard-teacher"></i> Tutors
                            <span class="filter-count"><?= $tutorCount ?></span>
                        </button>
                        <button class="filter-pill" data-filter="active">
                            <i class="fas fa-check"></i> Active
                            <span class="filter-count"><?= $activeCount ?></span>
                        </button>
                        <button class="filter-pill" data-filter="inactive">
                            <i class="fas fa-ban"></i> Inactive
                            <span class="filter-count"><?= $totalUsers - $activeCount ?></span>
                        </button>
                    </div>
                </div>

                <?php if (empty($users)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-users"></i></div>
                        <div class="table-empty-title">No users found</div>
                        <div class="table-empty-text">Get started by creating your first user</div>
                        <a href="/admin/users/create.php" class="btn btn-primary mt-16">
                            <i class="fas fa-user-plus"></i> Add First User
                        </a>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="id">
                                        ID <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="sortable" data-sort="name">
                                        User <i class="fas fa-sort"></i>
                                    </th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th class="sortable" data-sort="records">
                                        Records <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="sortable" data-sort="login">
                                        Last Login <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="table-cell-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr data-role="<?= htmlspecialchars($u['role']) ?>" 
                                        data-status="<?= htmlspecialchars($u['status']) ?>"
                                        data-id="<?= $u['user_id'] ?>"
                                        data-records="<?= $u['attendance_count'] ?>"
                                        data-login="<?= $u['last_login'] ?? '0' ?>">
                                        <td class="table-cell-id">#<?= $u['user_id'] ?></td>
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar-sm">
                                                    <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                                </div>
                                                <div class="user-info">
                                                    <span class="user-name"><?= htmlspecialchars($u['full_name']) ?></span>
                                                    <span class="user-email"><?= htmlspecialchars($u['email']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $u['role'] === 'administrator' ? 'badge-error' : 'badge-info' ?>">
                                                <i class="fas <?= $u['role'] === 'administrator' ? 'fa-user-shield' : 'fa-chalkboard-teacher' ?>"></i>
                                                <?= ucfirst($u['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-indicator <?= $u['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                                <span class="status-dot"></span>
                                                <?= ucfirst($u['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($u['attendance_count'] > 0): ?>
                                                <span class="record-count"><?= number_format($u['attendance_count']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($u['last_login']): ?>
                                                <span class="login-time" title="<?= formatDateTime($u['last_login'], 'F d, Y \a\t H:i:s') ?>">
                                                    <?= formatDateTime($u['last_login'], 'M d, Y') ?>
                                                    <small><?= formatDateTime($u['last_login'], 'H:i') ?></small>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="table-cell-actions">
                                            <div class="table-row-actions">
                                                <a href="/admin/users/edit.php?id=<?= $u['user_id'] ?>" 
                                                   class="table-action-btn" 
                                                   title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($u['user_id'] != $user['user_id']): ?>
                                                    <a href="/admin/users/delete.php?id=<?= $u['user_id'] ?>" 
                                                       class="table-action-btn action-delete"
                                                       title="Delete User">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="table-action-btn action-disabled" title="Cannot delete yourself">
                                                        <i class="fas fa-lock"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Table Footer -->
                    <div class="table-footer">
                        <div class="table-info">
                            Showing <span id="visibleCount"><?= $totalUsers ?></span> of <?= $totalUsers ?> users
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const usersTable = document.getElementById('usersTable');
        const visibleCount = document.getElementById('visibleCount');

        function updateVisibleCount() {
            const visibleRows = document.querySelectorAll('#usersTable tbody tr:not([style*="display: none"])');
            if (visibleCount) {
                visibleCount.textContent = visibleRows.length;
            }
        }

        searchInput?.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });

            updateVisibleCount();
        });

        // Filter functionality
        document.querySelectorAll('.filter-pill').forEach(btn => {
            btn.addEventListener('click', function() {
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('#usersTable tbody tr');
                
                // Update active state
                document.querySelectorAll('.filter-pill').forEach(b => b.classList.remove('filter-active'));
                this.classList.add('filter-active');
                
                // Clear search
                if (searchInput) searchInput.value = '';
                
                // Apply filter
                rows.forEach(row => {
                    const role = row.dataset.role;
                    const status = row.dataset.status;
                    
                    let show = false;
                    switch(filter) {
                        case 'all':
                            show = true;
                            break;
                        case 'administrator':
                        case 'tutor':
                            show = role === filter;
                            break;
                        case 'active':
                        case 'inactive':
                            show = status === filter;
                            break;
                    }
                    
                    row.style.display = show ? '' : 'none';
                });

                updateVisibleCount();
            });
        });

        // Auto-dismiss alerts after 5 seconds
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    </script>

    <style>
        /* Page-specific styles */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: var(--space-16);
            margin-bottom: var(--space-24);
        }

        @media (max-width: 1024px) {
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .stats-row {
                grid-template-columns: 1fr;
            }
        }

        .stat-card-compact {
            display: flex;
            align-items: center;
            gap: var(--space-16);
            padding: var(--space-16) var(--space-20);
        }

        .stat-card-compact .stat-card-icon {
            margin-bottom: 0;
        }

        .stat-card-info {
            flex: 1;
        }

        .stat-card-compact .stat-card-value {
            font-size: var(--font-size-24);
            margin-bottom: 0;
        }

        .stat-card-compact .stat-card-label {
            font-size: var(--font-size-12);
        }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            padding: var(--space-8) var(--space-12);
            background: var(--color-gray-100);
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-full);
            font-size: var(--font-size-13);
            font-weight: var(--font-weight-medium);
            color: var(--color-text-secondary);
            cursor: pointer;
            transition: all var(--duration-fast);
        }

        .filter-pill:hover {
            background: var(--color-gray-200);
            border-color: var(--color-border);
        }

        .filter-pill.filter-active {
            background: var(--color-primary);
            border-color: var(--color-primary);
            color: white;
        }

        .filter-count {
            padding: 2px 6px;
            background: rgba(0,0,0,0.1);
            border-radius: var(--radius-full);
            font-size: var(--font-size-11);
        }

        .filter-pill.filter-active .filter-count {
            background: rgba(255,255,255,0.2);
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: var(--space-12);
        }

        .user-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-full);
            background: var(--color-primary-pale);
            color: var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-14);
            flex-shrink: 0;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .user-name {
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-email {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            font-size: var(--font-size-13);
            font-weight: var(--font-weight-medium);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: var(--radius-full);
        }

        .status-active .status-dot {
            background: var(--color-success);
            box-shadow: 0 0 0 2px var(--color-success-light);
        }

        .status-active {
            color: var(--color-success-dark);
        }

        .status-inactive .status-dot {
            background: var(--color-gray-400);
        }

        .status-inactive {
            color: var(--color-text-tertiary);
        }

        .record-count {
            font-weight: var(--font-weight-semibold);
            color: var(--color-primary);
        }

        .login-time {
            display: flex;
            flex-direction: column;
            font-size: var(--font-size-13);
        }

        .login-time small {
            font-size: var(--font-size-11);
            color: var(--color-text-tertiary);
        }

        .text-muted {
            color: var(--color-text-disabled);
        }

        .action-disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-16) var(--space-20);
            border-top: 1px solid var(--color-border-light);
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .alert {
            transition: opacity 0.3s, transform 0.3s;
        }

        .alert-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: var(--space-8);
            color: inherit;
            opacity: 0.6;
            transition: opacity var(--duration-fast);
        }

        .alert-close:hover {
            opacity: 1;
        }

        .table-filters {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-8);
        }

        @media (max-width: 768px) {
            .table-header {
                flex-direction: column;
                gap: var(--space-16);
            }
            
            .table-search {
                width: 100%;
            }
            
            .table-filters {
                width: 100%;
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: var(--space-8);
            }
        }
    </style>
</body>
</html>
