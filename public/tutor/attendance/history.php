<?php
/**
 * Attendance History
 * View and manage attendance records
 * SAKOLA-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Attendance History';
$db = Database::getInstance();
$tutorId = Auth::id();

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Get filter parameters
$courseId = trim($_GET['course_id'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$status = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

// Get tutor's assigned courses
$assignedCourses = $db->fetchAll(
    "SELECT DISTINCT c.course_id, c.course_code, c.course_name, p.programme_name, l.level_name, s.semester_name
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN programmes p ON c.programme_id = p.programme_id
     JOIN levels l ON c.level_id = l.level_id
     JOIN semesters s ON c.semester_id = s.semester_id
     WHERE ca.tutor_id = ? ORDER BY c.course_code", [$tutorId]
);

// Build query
$query = "SELECT ar.*, s.student_number, CONCAT(s.first_name, ' ', s.last_name) as student_name, 
          c.course_code, c.course_name, cg.class_group_name, u.full_name as edited_by_name
          FROM attendance_records ar
          JOIN students s ON ar.student_id = s.student_id
          JOIN courses c ON ar.course_id = c.course_id
          JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
          LEFT JOIN users u ON ar.edited_by = u.user_id
          WHERE ar.tutor_id = ?";
$params = [$tutorId];

if ($courseId) { $query .= " AND ar.course_id = ?"; $params[] = (int)$courseId; }
if ($dateFrom) { $query .= " AND ar.attendance_date >= ?"; $params[] = $dateFrom; }
if ($dateTo) { $query .= " AND ar.attendance_date <= ?"; $params[] = $dateTo; }
if ($status) { $query .= " AND ar.attendance_status = ?"; $params[] = $status; }
if ($search) { 
    $query .= " AND (s.student_number LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR c.course_code LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Get total count
// Optimized: Only join tables if a search term is present
if ($search) {
    $countQuery = "SELECT COUNT(*) as total
          FROM attendance_records ar
          JOIN students s ON ar.student_id = s.student_id
          JOIN courses c ON ar.course_id = c.course_id
          JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
          WHERE ar.tutor_id = ?";
} else {
    $countQuery = "SELECT COUNT(*) as total FROM attendance_records ar WHERE ar.tutor_id = ?";
}

// Rebuild the WHERE conditions for the count query
$countParams = [$tutorId];

if ($courseId) { $countQuery .= " AND ar.course_id = ?"; $countParams[] = (int)$courseId; }
if ($dateFrom) { $countQuery .= " AND ar.attendance_date >= ?"; $countParams[] = $dateFrom; }
if ($dateTo) { $countQuery .= " AND ar.attendance_date <= ?"; $countParams[] = $dateTo; }
if ($status) { $countQuery .= " AND ar.attendance_status = ?"; $countParams[] = $status; }
if ($search) { 
    $countQuery .= " AND (s.student_number LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR c.course_code LIKE ?)";
    $searchParam = "%{$search}%";
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
}

$totalResult = $db->fetchOne($countQuery, $countParams);
$total = $totalResult['total'];
$totalPages = ceil($total / $perPage);

$query .= " ORDER BY ar.attendance_date DESC, c.course_code, s.student_number LIMIT $perPage OFFSET $offset";
$attendanceRecords = $db->fetchAll($query, $params);

$lockRule = $db->fetchOne("SELECT lock_period_hours FROM attendance_rules WHERE rule_id = 1");
$lockPeriodHours = $lockRule['lock_period_hours'] ?? 24;

// Build pagination URL
function buildPaginationUrl($pageNum, $filters) {
    $params = ['page' => $pageNum];
    if (!empty($filters['course_id'])) $params['course_id'] = $filters['course_id'];
    if (!empty($filters['date_from'])) $params['date_from'] = $filters['date_from'];
    if (!empty($filters['date_to'])) $params['date_to'] = $filters['date_to'];
    if (!empty($filters['status'])) $params['status'] = $filters['status'];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    return '?' . http_build_query($params);
}

$filters = [
    'course_id' => $courseId,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'status' => $status,
    'search' => $search
];

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_history_' . date('Y-m-d_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Course Code', 'Course Name', 'Student Number', 'Student Name', 'Class Group', 'Status', 'Remarks', 'Marked At']);
    
    $exportQuery = str_replace("LIMIT $perPage OFFSET $offset", '', $query);
    $exportRecords = $db->fetchAll($exportQuery, $params);
    
    foreach ($exportRecords as $r) {
        fputcsv($output, [
            $r['attendance_date'],
            $r['course_code'],
            $r['course_name'],
            $r['student_number'],
            $r['student_name'],
            $r['class_group_name'],
            ucfirst($r['attendance_status']),
            $r['remarks'] ?? '',
            $r['marked_at']
        ]);
    }
    
    fclose($output);
    Auth::logAction('export', 'attendance_records', null, 'Exported attendance history to CSV');
    exit;
}

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
    <style>
        /* Alert Animations */
        .alert {
            transition: opacity var(--duration-slow) var(--ease-out);
        }
        
        /* Table Responsive Enhancements */
        .table-cell-name {
            font-weight: var(--font-weight-medium);
        }
        
        .text-muted {
            color: var(--color-text-tertiary);
            font-size: var(--font-size-12);
        }
        
        /* Enhanced Table Cell Styles */
        .table-cell-date {
            display: flex;
            flex-direction: column;
        }
        
        .table-cell-date-main {
            font-weight: var(--font-weight-medium);
        }
        
        .table-cell-course {
            display: flex;
            flex-direction: column;
        }
        
        .table-cell-course-code {
            font-weight: var(--font-weight-semibold);
        }
        
        .table-cell-course-name {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }
        
        .table-cell-student {
            display: flex;
            flex-direction: column;
        }
        
        .table-cell-student-name {
            font-weight: var(--font-weight-medium);
        }
        
        .table-cell-student-number {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }
        
        .table-cell-class-group {
            font-weight: var(--font-weight-medium);
        }
        
        .table-cell-status {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
        }
        
        .table-cell-remarks {
            max-width: 150px;
            word-break: break-word;
        }
        
        .table-cell-marked-at {
            display: flex;
            flex-direction: column;
            gap: var(--space-2);
        }
        
        .table-cell-marked-date {
            font-weight: var(--font-weight-medium);
        }
        
        .table-cell-marked-time {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }
        
        .table-cell-edited {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
            font-style: italic;
        }
        
        .table-cell-actions {
            display: flex;
            justify-content: flex-start;
        }
        
        /* Responsive table adjustments */
        @media (max-width: 768px) {
            .data-table-wrapper {
                overflow-x: auto;
            }
            
            .data-table {
                min-width: 800px;
            }
            
            .table-cell-remarks {
                max-width: 100px;
            }
        }
        /* Responsive Grid */
        @media (max-width: 1024px) {
            .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .grid-4 {
                grid-template-columns: 1fr;
            }
        }
        
        /* Enhanced alignment and spacing */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: var(--space-16);
            margin-bottom: var(--space-24);
        }
        
        .page-header-content {
            flex: 1;
            min-width: 0;
        }
        
        .page-header-actions {
            display: flex;
            gap: var(--space-12);
            align-self: center;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: var(--space-12);
            padding: var(--space-20) var(--space-24);
            border-bottom: 1px solid var(--color-border);
        }
        
        .table-title {
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }
        
        /* Card header alignment */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: var(--space-12);
            margin-bottom: var(--space-20);
            padding-bottom: var(--space-16);
            border-bottom: 1px solid var(--color-border);
        }
        
        .card-title {
            display: flex;
            align-items: center;
            gap: var(--space-10);
        }
        
        /* Form alignment */
        .form-group {
            margin-bottom: var(--space-20);
        }
        
        .form-label {
            display: block;
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-medium);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
            display: flex;
            align-items: center;
            gap: var(--space-6);
        }
        
        /* Table cell alignment */
        .data-table th {
            padding: var(--space-12) var(--space-16);
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-secondary);
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--color-border);
        }
        
        .data-table td {
            padding: var(--space-16);
            font-size: var(--font-size-14);
            color: var(--color-text-primary);
            border-bottom: 1px solid var(--color-border);
            vertical-align: top;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .page-header-actions {
                align-self: stretch;
            }
            
            .table-header {
                flex-direction: column;
                align-items: stretch;
                gap: var(--space-12);
            }
            
            .card-header {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/tutor-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-history"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">View and manage your attendance records</p>
                </div>
                <div class="page-header-actions">
                    <a href="?export=csv<?= !empty($filters) && array_filter($filters) ? '&' . http_build_query($filters) : '' ?>" class="btn btn-success" id="exportBtn">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </a>
                    <a href="/tutor/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success" id="successAlert"><?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error" id="errorAlert"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php endif; ?>

            <!-- Filters Card -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-filter"></i>
                        Filter Records
                    </h2>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="window.location.href='history.php';">
                        <i class="fas fa-times"></i> Clear All
                    </button>
                </div>
                <div class="card-body">
                    <form method="GET" id="filterForm">
                        <div class="grid-4" style="gap: var(--space-16);">
                            <!-- Search -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-search"></i> Search
                                </label>
                                <input type="text" name="search" class="form-input" value="<?= htmlspecialchars($search) ?>" placeholder="Student, course...">
                            </div>
                            
                            <!-- Course -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-book-open"></i> Course
                                </label>
                                <select name="course_id" class="form-select">
                                    <option value="">All Courses</option>
                                    <?php foreach ($assignedCourses as $c): ?>
                                        <option value="<?= $c['course_id'] ?>" <?= $courseId == $c['course_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Date From -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-calendar-alt"></i> Date From
                                </label>
                                <input type="date" name="date_from" class="form-input" value="<?= htmlspecialchars($dateFrom) ?>" max="<?= date('Y-m-d') ?>">
                            </div>
                            
                            <!-- Date To -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-calendar-check"></i> Date To
                                </label>
                                <input type="date" name="date_to" class="form-input" value="<?= htmlspecialchars($dateTo) ?>" max="<?= date('Y-m-d') ?>">
                            </div>
                            
                            <!-- Status -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-flag"></i> Status
                                </label>
                                <select name="status" class="form-select">
                                    <option value="">All Statuses</option>
                                    <option value="present" <?= $status === 'present' ? 'selected' : '' ?>>Present</option>
                                    <option value="absent" <?= $status === 'absent' ? 'selected' : '' ?>>Absent</option>
                                    <option value="late" <?= $status === 'late' ? 'selected' : '' ?>>Late</option>
                                </select>
                            </div>
                            
                            <!-- Apply Button -->
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block" id="applyFiltersBtn">
                                    <i class="fas fa-filter"></i> Apply
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Records Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">
                        <i class="fas fa-list-alt"></i>
                        Attendance Records
                    </h2>
                    <span class="badge badge-info">Showing <?= count($attendanceRecords) ?> of <?= number_format($total) ?></span>
                </div>
                <?php if (empty($attendanceRecords)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-history"></i></div>
                        <div class="table-empty-title">No Records Found</div>
                        <div class="table-empty-text">No attendance records found matching your criteria.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="sortable">Date</th>
                                    <th>Course</th>
                                    <th>Student</th>
                                    <th>Class Group</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                    <th>Marked At</th>
                                    <th class="table-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceRecords as $r): 
                                    $hoursSinceMarked = (time() - strtotime($r['marked_at'])) / 3600;
                                    $isLocked = $r['is_locked'] || $hoursSinceMarked > $lockPeriodHours;
                                    $badgeClass = ['present' => 'badge-success', 'absent' => 'badge-danger', 'late' => 'badge-warning'][$r['attendance_status']] ?? 'badge-secondary';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="table-cell-date">
                                                <span class="table-cell-date-main"><?= date('M d, Y', strtotime($r['attendance_date'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-course">
                                                <strong class="table-cell-course-code"><?= htmlspecialchars($r['course_code']) ?></strong>
                                                <span class="table-cell-course-name"><?= htmlspecialchars($r['course_name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="table-cell-name">
                                            <div class="table-cell-student">
                                                <span class="table-cell-student-name"><?= htmlspecialchars($r['student_name']) ?></span>
                                                <span class="table-cell-student-number"><?= htmlspecialchars($r['student_number']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-class-group">
                                                <?= htmlspecialchars($r['class_group_name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-status">
                                                <span class="badge <?= $badgeClass ?>"><?= ucfirst($r['attendance_status']) ?></span>
                                                <?php if ($isLocked): ?><span class="badge badge-secondary">Locked</span><?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-remarks">
                                                <?= $r['remarks'] ? htmlspecialchars(substr($r['remarks'], 0, 30)) . (strlen($r['remarks']) > 30 ? '...' : '') : '<span class="text-muted">-</span>' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="table-cell-marked-at">
                                                <span class="table-cell-marked-date"><?= date('M d, Y', strtotime($r['marked_at'])) ?></span>
                                                <span class="table-cell-marked-time"><?= date('H:i', strtotime($r['marked_at'])) ?></span>
                                                <?php if ($r['edited_at']): ?>
                                                    <span class="table-cell-edited">Edited: <?= date('M d, H:i', strtotime($r['edited_at'])) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="table-actions">
                                            <div class="table-cell-actions">
                                                <?php if (!$isLocked): ?>
                                                    <a href="edit-attendance.php?id=<?= $r['attendance_id'] ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </div>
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

            <!-- Lock Period Info -->
            <div class="content-card">
                <div class="card-body">
                    <div class="alert alert-info" style="margin: 0;">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <strong>Lock Period:</strong> <?= $lockPeriodHours ?> hours. Records can be edited within this period, after which they become permanent.
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');
            
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 300);
                }, 4000);
            }
            
            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.style.opacity = '0';
                    setTimeout(() => errorAlert.remove(), 300);
                }, 6000);
            }
            
            // Apply filters button loading state
            const applyBtn = document.getElementById('applyFiltersBtn');
            const filterForm = document.getElementById('filterForm');
            if (filterForm && applyBtn) {
                filterForm.addEventListener('submit', function() {
                    applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
                    applyBtn.disabled = true;
                });
            }
            
            // Export button loading state
            const exportBtn = document.getElementById('exportBtn');
            if (exportBtn) {
                exportBtn.addEventListener('click', function(e) {
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
                    this.disabled = true;
                    
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                        this.disabled = false;
                    }, 2000);
                });
            }
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey || e.metaKey) {
                    if (e.key === 'f') {
                        e.preventDefault();
                        const searchInput = document.querySelector('input[name="search"]');
                        if (searchInput) searchInput.focus();
                    } else if (e.key === 'e') {
                        e.preventDefault();
                        if (exportBtn) exportBtn.click();
                    }
                }
            });
        });
    </script>
</body>
</html>
