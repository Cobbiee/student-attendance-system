<?php
/**
 * System Logs Viewer
 * View and monitor all system activity logs
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'System Logs';
$db = Database::getInstance();

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Filters
$actionType = trim($_GET['action_type'] ?? '');
$entityType = trim($_GET['entity_type'] ?? '');
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$search = trim($_GET['search'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

// Build query
$where = [];
$params = [];

if ($actionType) {
    $where[] = "sl.action_type = ?";
    $params[] = $actionType;
}

if ($entityType) {
    $where[] = "sl.entity_type = ?";
    $params[] = $entityType;
}

if ($userId) {
    $where[] = "sl.user_id = ?";
    $params[] = $userId;
}

if ($search) {
    $where[] = "(sl.action_description ILIKE ? OR u.full_name ILIKE ? OR u.email ILIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($dateFrom) {
    $where[] = "sl.created_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}

if ($dateTo) {
    $where[] = "sl.created_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get logs
$logs = $db->fetchAll(
    "SELECT sl.*, u.full_name, u.email 
     FROM system_logs sl
     LEFT JOIN users u ON sl.user_id = u.user_id
     $whereClause
     ORDER BY sl.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

// Get total count
$totalResult = $db->fetchOne(
    "SELECT COUNT(*) as total FROM system_logs sl 
     LEFT JOIN users u ON sl.user_id = u.user_id
     $whereClause",
    $params
);
$total = $totalResult['total'];
$totalPages = ceil($total / $perPage);

// Get users for filter
$users = $db->fetchAll("SELECT user_id, full_name, email FROM users ORDER BY full_name");

// Build pagination URL
function buildPaginationUrl($pageNum, $filters) {
    $params = ['page' => $pageNum];
    if (!empty($filters['action_type'])) $params['action_type'] = $filters['action_type'];
    if (!empty($filters['entity_type'])) $params['entity_type'] = $filters['entity_type'];
    if (!empty($filters['user_id'])) $params['user_id'] = $filters['user_id'];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    if (!empty($filters['date_from'])) $params['date_from'] = $filters['date_from'];
    if (!empty($filters['date_to'])) $params['date_to'] = $filters['date_to'];
    return '?' . http_build_query($params);
}

$filters = compact('actionType', 'entityType', 'userId', 'search', 'dateFrom', 'dateTo');

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="system_logs_' . date('Y-m-d_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date/Time', 'User', 'Email', 'Action', 'Entity', 'Description', 'IP Address']);
    
    // Get all matching logs for export
    $exportLogs = $db->fetchAll(
        "SELECT sl.*, u.full_name, u.email 
         FROM system_logs sl
         LEFT JOIN users u ON sl.user_id = u.user_id
         $whereClause
         ORDER BY sl.created_at DESC",
        $params
    );
    
    foreach ($exportLogs as $log) {
        fputcsv($output, [
            $log['created_at'],
            $log['full_name'] ?? 'System',
            $log['email'] ?? 'N/A',
            strtoupper($log['action_type']),
            $log['entity_type'],
            $log['action_description'],
            $log['ip_address'] ?? 'N/A'
        ]);
    }
    
    fclose($output);
    Auth::logAction('export', 'system_logs', null, 'Exported system logs to CSV');
    exit;
}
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
                        <i class="fas fa-history"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">View and monitor all system activities</p>
                </div>
                <div class="page-header-actions">
                    <a href="?export=csv<?= !empty($filters) ? '&' . http_build_query($filters) : '' ?>" class="btn btn-success" id="exportBtn">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </a>
                    <span class="badge badge-secondary"><?= number_format($total) ?> logs</span>
                </div>
            </div>

            <!-- Filters Card -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-filter"></i>
                        Filters & Search
                    </h2>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('filterForm').reset(); window.location.href='/admin/logs.php';">
                        <i class="fas fa-times"></i> Clear All
                    </button>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="filter-form" id="filterForm">
                        <div class="grid-4 gap-16">
                            <!-- Search -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-search"></i> Search
                                </label>
                                <input type="text" name="search" class="form-input" 
                                       value="<?= htmlspecialchars($search) ?>" 
                                       placeholder="Search description, user, email...">
                            </div>

                            <!-- Action Type -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-bolt"></i> Action Type
                                </label>
                                <select name="action_type" class="form-select">
                                    <option value="">All Actions</option>
                                    <option value="login" <?= $actionType === 'login' ? 'selected' : '' ?>>Login</option>
                                    <option value="logout" <?= $actionType === 'logout' ? 'selected' : '' ?>>Logout</option>
                                    <option value="create" <?= $actionType === 'create' ? 'selected' : '' ?>>Create</option>
                                    <option value="update" <?= $actionType === 'update' ? 'selected' : '' ?>>Update</option>
                                    <option value="delete" <?= $actionType === 'delete' ? 'selected' : '' ?>>Delete</option>
                                    <option value="export" <?= $actionType === 'export' ? 'selected' : '' ?>>Export</option>
                                </select>
                            </div>

                            <!-- Entity Type -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-cube"></i> Entity Type
                                </label>
                                <input type="text" name="entity_type" class="form-input" 
                                       value="<?= htmlspecialchars($entityType) ?>" 
                                       placeholder="e.g., users, students">
                            </div>

                            <!-- User Filter -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> User
                                </label>
                                <select name="user_id" class="form-select">
                                    <option value="">All Users</option>
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?= $u['user_id'] ?>" <?= $userId === $u['user_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Date From -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-calendar-alt"></i> Date From
                                </label>
                                <input type="date" name="date_from" class="form-input" 
                                       value="<?= htmlspecialchars($dateFrom) ?>" 
                                       max="<?= date('Y-m-d') ?>">
                            </div>

                            <!-- Date To -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-calendar-check"></i> Date To
                                </label>
                                <input type="date" name="date_to" class="form-input" 
                                       value="<?= htmlspecialchars($dateTo) ?>" 
                                       max="<?= date('Y-m-d') ?>">
                            </div>

                            <!-- Filter Actions -->
                            <div class="form-group" style="display: flex; align-items: flex-end; gap: 8px;">
                                <button type="submit" class="btn btn-primary" style="flex: 1;" id="applyFiltersBtn">
                                    <i class="fas fa-filter"></i> Apply
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Logs Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">
                        <i class="fas fa-list-alt"></i>
                        Activity Logs
                    </h2>
                    <span class="badge badge-info">Showing <?= count($logs) ?> of <?= number_format($total) ?></span>
                </div>
                <?php if (empty($logs)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-history"></i></div>
                        <div class="table-empty-title">No Logs Found</div>
                        <div class="table-empty-text">No logs found matching your criteria. Try adjusting your filters.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="sortable">Date/Time</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Description</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; flex-direction: column;">
                                                <span class="text-nowrap"><?= date('M d, Y', strtotime($log['created_at'])) ?></span>
                                                <span class="text-muted" style="font-size: 12px;"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-name">
                                                <?= htmlspecialchars($log['full_name'] ?? 'System') ?>
                                                <?php if ($log['email']): ?>
                                                    <span class="text-muted" style="font-size: 12px; display: block;"><?= htmlspecialchars($log['email']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $actionBadges = [
                                                'login' => 'badge-success',
                                                'logout' => 'badge-info',
                                                'create' => 'badge-success',
                                                'update' => 'badge-warning',
                                                'delete' => 'badge-danger',
                                                'export' => 'badge-info'
                                            ];
                                            $badgeClass = $actionBadges[$log['action_type']] ?? 'badge-secondary';
                                            ?>
                                            <span class="badge <?= $badgeClass ?>">
                                                <?= strtoupper($log['action_type']) ?>
                                            </span>
                                        </td>
                                        <td><code><?= htmlspecialchars($log['entity_type']) ?></code></td>
                                        <td><?= htmlspecialchars($log['action_description']) ?></td>
                                        <td>
                                            <span class="text-muted" style="font-family: 'Courier New', monospace; font-size: 12px;">
                                                <?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-wrapper">
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="<?= buildPaginationUrl(1, $filters) ?>" class="pagination-btn" title="First page">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                    <a href="<?= buildPaginationUrl($page - 1, $filters) ?>" class="pagination-btn" title="Previous page">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                <?php endif; ?>

                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                if ($startPage > 1): ?>
                                    <a href="<?= buildPaginationUrl(1, $filters) ?>" class="pagination-btn">1</a>
                                    <?php if ($startPage > 2): ?>
                                        <span class="pagination-ellipsis">...</span>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <?php if ($i === $page): ?>
                                        <span class="pagination-btn active"><?= $i ?></span>
                                    <?php else: ?>
                                        <a href="<?= buildPaginationUrl($i, $filters) ?>" class="pagination-btn"><?= $i ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <?php if ($endPage < $totalPages): ?>
                                    <?php if ($endPage < $totalPages - 1): ?>
                                        <span class="pagination-ellipsis">...</span>
                                    <?php endif; ?>
                                    <a href="<?= buildPaginationUrl($totalPages, $filters) ?>" class="pagination-btn"><?= $totalPages ?></a>
                                <?php endif; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="<?= buildPaginationUrl($page + 1, $filters) ?>" class="pagination-btn" title="Next page">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                    <a href="<?= buildPaginationUrl($totalPages, $filters) ?>" class="pagination-btn" title="Last page">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="pagination-info">
                                Page <?= $page ?> of <?= $totalPages ?> (<?= number_format($total) ?> total)
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Date range validation
            const dateFrom = document.querySelector('input[name="date_from"]');
            const dateTo = document.querySelector('input[name="date_to"]');
            
            if (dateFrom && dateTo) {
                dateFrom.addEventListener('change', function() {
                    if (dateTo.value && this.value > dateTo.value) {
                        dateTo.value = this.value;
                    }
                });
                
                dateTo.addEventListener('change', function() {
                    if (dateFrom.value && this.value < dateFrom.value) {
                        dateFrom.value = this.value;
                    }
                });
            }
            
            // Export button loading state
            const exportBtn = document.getElementById('exportBtn');
            if (exportBtn) {
                exportBtn.addEventListener('click', function() {
                    const originalHTML = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
                    this.style.pointerEvents = 'none';
                    
                    // Restore after 3 seconds (file should have downloaded by then)
                    setTimeout(() => {
                        this.innerHTML = originalHTML;
                        this.style.pointerEvents = '';
                    }, 3000);
                });
            }
            
            // Apply filters button loading state
            const applyBtn = document.getElementById('applyFiltersBtn');
            if (applyBtn) {
                const form = document.getElementById('filterForm');
                form.addEventListener('submit', function() {
                    applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
                    applyBtn.disabled = true;
                });
            }
            
            // Real-time search suggestion
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    const value = this.value;
                    
                    if (value.length > 0) {
                        this.style.borderColor = 'var(--color-primary)';
                    } else {
                        this.style.borderColor = '';
                    }
                });
            }
            
            // Highlight active filters
            const activeFilters = [];
            const selects = document.querySelectorAll('.filter-form select');
            const inputs = document.querySelectorAll('.filter-form input[type="text"], .filter-form input[type="date"]');
            
            selects.forEach(select => {
                if (select.value) {
                    select.style.borderColor = 'var(--color-primary)';
                    select.style.backgroundColor = 'rgba(14, 165, 233, 0.05)';
                }
            });
            
            inputs.forEach(input => {
                if (input.value) {
                    input.style.borderColor = 'var(--color-primary)';
                    input.style.backgroundColor = 'rgba(14, 165, 233, 0.05)';
                }
            });
        });
    </script>
    
    <style>
        .gap-16 {
            gap: 16px;
        }
        
        code {
            background: rgba(14, 165, 233, 0.1);
            color: #0EA5E9;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
        
        .text-nowrap {
            white-space: nowrap;
        }
        
        .text-muted {
            color: var(--color-gray-500);
        }
        
        @media (max-width: 1024px) {
            .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 640px) {
            .grid-4 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
