<?php
/**
 * Student Management - List All Students
 * Administrative portal for managing student records
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Handle export request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $students = $db->fetchAll(
        "SELECT s.student_number, CONCAT(s.first_name, ' ', s.last_name) AS full_name, 
                s.first_name, s.last_name, s.email, s.phone_number,
                p.programme_name, l.level_name, cg.class_group_name,
                s.enrollment_date, s.enrollment_status
         FROM students s
         LEFT JOIN programmes p ON s.programme_id = p.programme_id
         LEFT JOIN levels l ON s.level_id = l.level_id
         LEFT JOIN class_groups cg ON s.class_group_id = cg.class_group_id
         ORDER BY s.last_name, s.first_name"
    );
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="students-export-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Student Number', 'Full Name', 'Email', 'Phone', 'Programme', 'Level', 'Class Group', 'Enrollment Date', 'Status']);
    
    foreach ($students as $s) {
        fputcsv($output, [
            $s['student_number'],
            $s['full_name'],
            $s['email'] ?? '',
            $s['phone_number'] ?? '',
            $s['programme_name'] ?? '',
            $s['level_name'] ?? '',
            $s['class_group_name'] ?? '',
            $s['enrollment_date'] ?? '',
            $s['enrollment_status']
        ]);
    }
    
    fclose($output);
    exit;
}

// Get filter parameters
$programmeFilter = $_GET['programme'] ?? '';
$levelFilter = $_GET['level'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Build query with filters
$whereConditions = [];
$params = [];

if ($programmeFilter) {
    $whereConditions[] = "s.programme_id = ?";
    $params[] = $programmeFilter;
}

if ($levelFilter) {
    $whereConditions[] = "s.level_id = ?";
    $params[] = $levelFilter;
}

if ($statusFilter) {
    $whereConditions[] = "s.enrollment_status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get all students with related data
$students = $db->fetchAll(
    "SELECT s.*, CONCAT(s.first_name, ' ', s.last_name) AS full_name,
            p.programme_name, l.level_name, cg.class_group_name
     FROM students s
     LEFT JOIN programmes p ON s.programme_id = p.programme_id
     LEFT JOIN levels l ON s.level_id = l.level_id
     LEFT JOIN class_groups cg ON s.class_group_id = cg.class_group_id
     $whereClause
     ORDER BY s.created_at DESC",
    $params
);

// Get dropdown data for filters
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");

// Calculate statistics
$totalStudents = count($students);
$activeCount = 0;
$graduatedCount = 0;
$deferredCount = 0;
$withdrawnCount = 0;

// Get overall counts
$stats = $db->fetchAll("SELECT enrollment_status, COUNT(*) as count FROM students GROUP BY enrollment_status");
foreach ($stats as $stat) {
    switch ($stat['enrollment_status']) {
        case 'active': $activeCount = $stat['count']; break;
        case 'graduated': $graduatedCount = $stat['count']; break;
        case 'deferred': $deferredCount = $stat['count']; break;
        case 'withdrawn': $withdrawnCount = $stat['count']; break;
    }
}
$totalAll = $activeCount + $graduatedCount + $deferredCount + $withdrawnCount;

$successMessage = success();
$errorMessage = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
clearFlashData();

$pageTitle = 'Student Management';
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
                        <i class="fas fa-user-graduate"></i>
                        Student Management
                    </h1>
                    <p class="page-subtitle">Manage student enrollment and records</p>
                </div>
                <div class="page-header-actions">
                    <div class="dropdown">
                        <button class="btn btn-secondary dropdown-toggle" type="button">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a href="?export=csv" class="dropdown-item">
                                <i class="fas fa-file-csv"></i> Export to CSV
                            </a>
                            <a href="javascript:window.print()" class="dropdown-item">
                                <i class="fas fa-print"></i> Print List
                            </a>
                        </div>
                    </div>
                    <a href="/admin/students/upload.php" class="btn btn-secondary">
                        <i class="fas fa-upload"></i> Bulk Import
                    </a>
                    <a href="/admin/students/create.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add Student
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
                        <div class="stat-card-value"><?= number_format($totalAll) ?></div>
                        <div class="stat-card-label">Total Students</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($activeCount) ?></div>
                        <div class="stat-card-label">Active</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($graduatedCount) ?></div>
                        <div class="stat-card-label">Graduated</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($deferredCount) ?></div>
                        <div class="stat-card-label">Deferred</div>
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

            <!-- Students Table -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-search">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-input" placeholder="Search by name, student number, or email..." id="searchInput" autocomplete="off">
                    </div>
                    <div class="table-filters">
                        <select class="form-select form-select-sm" id="programmeFilter" onchange="applyFilters()">
                            <option value="">All Programmes</option>
                            <?php foreach ($programmes as $prog): ?>
                                <option value="<?= $prog['programme_id'] ?>" <?= $programmeFilter == $prog['programme_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prog['programme_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select class="form-select form-select-sm" id="levelFilter" onchange="applyFilters()">
                            <option value="">All Levels</option>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?= $level['level_id'] ?>" <?= $levelFilter == $level['level_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($level['level_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select class="form-select form-select-sm" id="statusFilter" onchange="applyFilters()">
                            <option value="">All Status</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="graduated" <?= $statusFilter === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                            <option value="deferred" <?= $statusFilter === 'deferred' ? 'selected' : '' ?>>Deferred</option>
                            <option value="withdrawn" <?= $statusFilter === 'withdrawn' ? 'selected' : '' ?>>Withdrawn</option>
                        </select>
                        <?php if ($programmeFilter || $levelFilter || $statusFilter): ?>
                            <a href="/admin/students.php" class="btn btn-ghost btn-sm">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (empty($students)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-user-graduate"></i></div>
                        <div class="table-empty-title">No students found</div>
                        <div class="table-empty-text">
                            <?php if ($programmeFilter || $levelFilter || $statusFilter): ?>
                                No students match your current filters. Try adjusting your search criteria.
                            <?php else: ?>
                                Get started by adding your first student or importing from CSV.
                            <?php endif; ?>
                        </div>
                        <div class="table-empty-actions">
                            <a href="/admin/students/create.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Add Student
                            </a>
                            <a href="/admin/students/upload.php" class="btn btn-secondary">
                                <i class="fas fa-upload"></i> Import CSV
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table" id="studentsTable">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="number">
                                        Student # <i class="fas fa-sort"></i>
                                    </th>
                                    <th class="sortable" data-sort="name">
                                        Student <i class="fas fa-sort"></i>
                                    </th>
                                    <th>Programme</th>
                                    <th>Level</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th class="table-cell-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr data-status="<?= htmlspecialchars($student['enrollment_status']) ?>">
                                        <td>
                                            <span class="student-number"><?= htmlspecialchars($student['student_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="student-cell">
                                                <div class="student-avatar">
                                                    <?= strtoupper(substr($student['full_name'] ?? $student['first_name'] ?? '', 0, 1)) ?>
                                                </div>
                                                <div class="student-info">
                                                    <span class="student-name"><?= htmlspecialchars($student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name'])) ?></span>
                                                    <?php if ($student['email']): ?>
                                                        <span class="student-email"><?= htmlspecialchars($student['email']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($student['programme_name']): ?>
                                                <span class="badge badge-primary"><?= htmlspecialchars($student['programme_name']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($student['level_name'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($student['class_group_name'] ?? '—') ?></td>
                                        <td>
                                            <?php
                                            $statusConfig = [
                                                'active' => ['class' => 'status-active', 'icon' => 'fa-check-circle'],
                                                'graduated' => ['class' => 'status-graduated', 'icon' => 'fa-graduation-cap'],
                                                'deferred' => ['class' => 'status-deferred', 'icon' => 'fa-pause-circle'],
                                                'withdrawn' => ['class' => 'status-withdrawn', 'icon' => 'fa-times-circle']
                                            ];
                                            $config = $statusConfig[$student['enrollment_status']] ?? ['class' => '', 'icon' => 'fa-circle'];
                                            ?>
                                            <span class="status-badge <?= $config['class'] ?>">
                                                <i class="fas <?= $config['icon'] ?>"></i>
                                                <?= ucfirst($student['enrollment_status']) ?>
                                            </span>
                                        </td>
                                        <td class="table-cell-actions">
                                            <div class="table-row-actions">
                                                <a href="/admin/students/view.php?id=<?= $student['student_id'] ?>" 
                                                   class="table-action-btn" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="/admin/students/edit.php?id=<?= $student['student_id'] ?>" 
                                                   class="table-action-btn" title="Edit Student">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="/admin/students/delete.php?id=<?= $student['student_id'] ?>" 
                                                   class="table-action-btn action-delete" title="Delete Student">
                                                    <i class="fas fa-trash"></i>
                                                </a>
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
                            Showing <span id="visibleCount"><?= $totalStudents ?></span> of <?= $totalStudents ?> students
                        </div>
                        <div class="table-pagination" id="pagination">
                            <!-- Pagination will be added via JavaScript for large datasets -->
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/assets/js/sidebar.js" defer></script>
    <script src="/assets/js/navbar.js" defer></script>
    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const visibleCountEl = document.getElementById('visibleCount');

        function updateVisibleCount() {
            const visibleRows = document.querySelectorAll('#studentsTable tbody tr:not([style*="display: none"])');
            if (visibleCountEl) {
                visibleCountEl.textContent = visibleRows.length;
            }
        }

        searchInput?.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#studentsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });

            updateVisibleCount();
        });

        // Apply filters
        function applyFilters() {
            const programme = document.getElementById('programmeFilter').value;
            const level = document.getElementById('levelFilter').value;
            const status = document.getElementById('statusFilter').value;
            
            let url = '/admin/students.php?';
            const params = [];
            
            if (programme) params.push('programme=' + programme);
            if (level) params.push('level=' + level);
            if (status) params.push('status=' + status);
            
            window.location.href = url + params.join('&');
        }

        // Dropdown toggle
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                const menu = this.nextElementSibling;
                menu.classList.toggle('show');
            });
        });

        // Close dropdowns on outside click
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        });

        // Auto-dismiss alerts faster for better UX
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 150);
            }, 3000);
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

        .student-number {
            font-family: 'SF Mono', Monaco, 'Courier New', monospace;
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
            background: var(--color-gray-100);
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-md);
        }

        .student-cell {
            display: flex;
            align-items: center;
            gap: var(--space-12);
        }

        .student-avatar {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--color-primary), var(--color-primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-14);
            flex-shrink: 0;
        }

        .student-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .student-name {
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
        }

        .student-email {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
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

        .status-active {
            background: var(--color-success-light);
            color: var(--color-success-dark);
        }

        .status-graduated {
            background: var(--color-primary-pale);
            color: var(--color-primary-dark);
        }

        .status-deferred {
            background: var(--color-warning-light);
            color: var(--color-warning-dark);
        }

        .status-withdrawn {
            background: var(--color-error-light);
            color: var(--color-error-dark);
        }

        .table-filters {
            display: flex;
            gap: var(--space-12);
            align-items: center;
            flex-wrap: wrap;
        }

        .form-select-sm {
            height: 36px;
            padding: var(--space-8) var(--space-12);
            font-size: var(--font-size-13);
            min-width: 140px;
        }

        .table-empty-actions {
            display: flex;
            gap: var(--space-12);
            margin-top: var(--space-16);
            justify-content: center;
        }

        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            min-width: 180px;
            padding: var(--space-8) 0;
            z-index: 100;
            display: none;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: var(--space-10);
            padding: var(--space-10) var(--space-16);
            color: var(--color-text-primary);
            text-decoration: none;
            font-size: var(--font-size-14);
            transition: background var(--duration-fast);
        }

        .dropdown-item:hover {
            background: var(--color-gray-100);
        }

        .dropdown-item i {
            width: 16px;
            color: var(--color-text-secondary);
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

        .text-muted {
            color: var(--color-text-disabled);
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

        @media print {
            .page-header-actions, .table-filters, .table-cell-actions, .alert, .stats-row { display: none !important; }
            .sidebar, .top-navbar { display: none !important; }
            .main-content { margin: 0 !important; padding: 20px !important; }
        }
    </style>
</body>
</html>
