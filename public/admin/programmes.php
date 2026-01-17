<?php
/**
 * Programme Management
 * List all programmes with statistics and class groups
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Build query with filters
$whereConditions = [];
$params = [];

if ($statusFilter) {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get all programmes
$programmes = $db->fetchAll(
    "SELECT * FROM programmes $whereClause ORDER BY programme_name",
    $params
);

// Filter by search term if provided
if ($searchTerm) {
    $searchLower = strtolower($searchTerm);
    $programmes = array_filter($programmes, function($p) use ($searchLower) {
        return strpos(strtolower($p['programme_name']), $searchLower) !== false ||
               strpos(strtolower($p['programme_code']), $searchLower) !== false;
    });
}

// Get statistics
$stats = $db->fetchOne(
    "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count
     FROM programmes"
);

// Get student counts per programme
$studentCounts = $db->fetchAll(
    "SELECT programme_id, COUNT(*) as student_count FROM students GROUP BY programme_id"
);
$studentsByProgramme = [];
foreach ($studentCounts as $sc) {
    $studentsByProgramme[$sc['programme_id']] = $sc['student_count'];
}

// Get class group counts per programme
$classGroupCounts = $db->fetchAll(
    "SELECT programme_id, COUNT(*) as group_count FROM class_groups GROUP BY programme_id"
);
$classGroupsByProgramme = [];
foreach ($classGroupCounts as $cg) {
    $classGroupsByProgramme[$cg['programme_id']] = $cg['group_count'];
}

// Get levels
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");

$successMessage = success();
$errorMessage = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
clearFlashData();

$pageTitle = 'Programmes & Classes';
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
                        <i class="fas fa-graduation-cap"></i>
                        Programmes & Classes
                    </h1>
                    <p class="page-subtitle">Manage academic programmes and class groups</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/programmes/create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Programme
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-row">
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($stats['total'] ?? 0) ?></div>
                        <div class="stat-card-label">Total Programmes</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($stats['active_count'] ?? 0) ?></div>
                        <div class="stat-card-label">Active</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($stats['inactive_count'] ?? 0) ?></div>
                        <div class="stat-card-label">Inactive</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= count($levels) ?></div>
                        <div class="stat-card-label">Levels</div>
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

            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="filter-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" class="form-input" placeholder="Search programmes..." value="<?= htmlspecialchars($searchTerm) ?>">
                </div>
                <div class="filter-options">
                    <select class="form-select" id="statusFilter" onchange="applyFilters()">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <?php if ($statusFilter || $searchTerm): ?>
                        <a href="/admin/programmes.php" class="btn btn-ghost btn-sm">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Programmes Grid -->
            <?php if (empty($programmes)): ?>
                <div class="content-card">
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-building"></i></div>
                        <div class="table-empty-title">No programmes found</div>
                        <div class="table-empty-text">
                            <?php if ($statusFilter || $searchTerm): ?>
                                No programmes match your current filters. Try adjusting your search.
                            <?php else: ?>
                                Get started by creating your first programme.
                            <?php endif; ?>
                        </div>
                        <div class="table-empty-actions">
                            <a href="/admin/programmes/create.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create Programme
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="programmes-grid">
                    <?php foreach ($programmes as $prog): 
                        $studentCount = $studentsByProgramme[$prog['programme_id']] ?? 0;
                        $classGroupCount = $classGroupsByProgramme[$prog['programme_id']] ?? 0;
                    ?>
                        <div class="programme-card">
                            <div class="programme-card-header">
                                <div class="programme-code"><?= htmlspecialchars($prog['programme_code']) ?></div>
                                <span class="status-badge status-<?= $prog['status'] ?>">
                                    <i class="fas fa-circle"></i>
                                    <?= ucfirst($prog['status']) ?>
                                </span>
                            </div>
                            <div class="programme-card-body">
                                <h3 class="programme-name"><?= htmlspecialchars($prog['programme_name']) ?></h3>
                                <?php if ($prog['description']): ?>
                                    <p class="programme-description"><?= htmlspecialchars(substr($prog['description'], 0, 100)) ?><?= strlen($prog['description']) > 100 ? '...' : '' ?></p>
                                <?php endif; ?>
                                
                                <div class="programme-stats">
                                    <div class="programme-stat">
                                        <i class="fas fa-clock"></i>
                                        <span><?= $prog['duration_years'] ?> Years</span>
                                    </div>
                                    <div class="programme-stat">
                                        <i class="fas fa-users"></i>
                                        <span><?= number_format($studentCount) ?> Students</span>
                                    </div>
                                    <div class="programme-stat">
                                        <i class="fas fa-layer-group"></i>
                                        <span><?= number_format($classGroupCount) ?> Classes</span>
                                    </div>
                                </div>
                            </div>
                            <div class="programme-card-footer">
                                <a href="/admin/programmes/edit.php?id=<?= $prog['programme_id'] ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="/admin/students.php?programme=<?= $prog['programme_id'] ?>" class="btn btn-ghost btn-sm">
                                    <i class="fas fa-users"></i> Students
                                </a>
                                <a href="/admin/programmes/delete.php?id=<?= $prog['programme_id'] ?>" class="btn btn-ghost btn-sm action-delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="/assets/js/sidebar.js" defer></script>
    <script src="/assets/js/navbar.js" defer></script>
    <script>
        // Search functionality - reduced debounce time
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;
        
        searchInput?.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });

        function applyFilters() {
            const search = document.getElementById('searchInput')?.value || '';
            const status = document.getElementById('statusFilter')?.value || '';
            
            let url = '/admin/programmes.php?';
            const params = [];
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (status) params.push('status=' + status);
            
            window.location.href = url + params.join('&');
        }

        // Auto-dismiss alerts faster
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 150);
            }, 3000);
        });
    </script>

    <style>
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: var(--space-16);
            margin-bottom: var(--space-24);
        }

        @media (max-width: 1024px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 640px) {
            .stats-row { grid-template-columns: 1fr; }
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

        .stat-card-info { flex: 1; }

        .stat-card-compact .stat-card-value {
            font-size: var(--font-size-24);
            margin-bottom: 0;
        }

        .stat-card-compact .stat-card-label {
            font-size: var(--font-size-12);
        }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: var(--space-16);
            margin-bottom: var(--space-24);
            flex-wrap: wrap;
        }

        .filter-search {
            position: relative;
            flex: 1;
            max-width: 400px;
        }

        .filter-search i {
            position: absolute;
            left: var(--space-12);
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-text-tertiary);
        }

        .filter-search .form-input {
            padding-left: var(--space-40);
        }

        .filter-options {
            display: flex;
            gap: var(--space-12);
            align-items: center;
        }

        .programmes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: var(--space-20);
        }

        .programme-card {
            background: white;
            border-radius: var(--radius-xl);
            border: 1px solid var(--color-border-light);
            overflow: hidden;
            transition: all var(--duration-normal);
        }

        .programme-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .programme-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-16) var(--space-20);
            background: var(--color-gray-50);
            border-bottom: 1px solid var(--color-border-light);
        }

        .programme-code {
            font-family: 'SF Mono', Monaco, monospace;
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-bold);
            color: var(--color-primary);
            background: var(--color-primary-pale);
            padding: var(--space-4) var(--space-10);
            border-radius: var(--radius-md);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            padding: var(--space-4) var(--space-10);
            border-radius: var(--radius-full);
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-medium);
        }

        .status-badge i { font-size: 6px; }

        .status-active {
            background: var(--color-success-light);
            color: var(--color-success-dark);
        }

        .status-inactive {
            background: var(--color-warning-light);
            color: var(--color-warning-dark);
        }

        .programme-card-body {
            padding: var(--space-20);
        }

        .programme-name {
            font-family: var(--font-family-heading);
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }

        .programme-description {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            margin-bottom: var(--space-16);
            line-height: 1.5;
        }

        .programme-stats {
            display: flex;
            gap: var(--space-16);
            flex-wrap: wrap;
        }

        .programme-stat {
            display: flex;
            align-items: center;
            gap: var(--space-6);
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .programme-stat i {
            color: var(--color-text-tertiary);
        }

        .programme-card-footer {
            display: flex;
            gap: var(--space-8);
            padding: var(--space-16) var(--space-20);
            border-top: 1px solid var(--color-border-light);
            background: var(--color-gray-50);
        }

        .action-delete {
            margin-left: auto;
            color: var(--color-text-tertiary);
        }

        .action-delete:hover {
            color: var(--color-error);
            background: var(--color-error-light);
        }

        .table-empty-actions {
            display: flex;
            gap: var(--space-12);
            margin-top: var(--space-16);
            justify-content: center;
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
        }

        .alert-close:hover {
            opacity: 1;
        }
    </style>
</body>
</html>
