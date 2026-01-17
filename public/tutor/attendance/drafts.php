<?php
/**
 * Draft Attendance Management
 * View, edit, complete, or delete draft attendance records
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Draft Attendance';
$db = Database::getInstance();
$tutorId = Auth::id();

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Filters
$courseFilter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$sortBy = $_GET['sort'] ?? 'date_desc';

// Handle delete draft
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_draft'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $classGroupId = (int)($_POST['class_group_id'] ?? 0);
        $attendanceDate = $_POST['attendance_date'] ?? '';
        
        if ($courseId && $classGroupId && $attendanceDate) {
            // Verify ownership
            $verify = $db->fetchOne(
                "SELECT COUNT(*) as count FROM attendance_records 
                 WHERE course_id = ? AND class_group_id = ? AND attendance_date = ? 
                 AND tutor_id = ? AND is_draft = TRUE",
                [$courseId, $classGroupId, $attendanceDate, $tutorId]
            );
            
            if ($verify['count'] > 0) {
                $db->execute(
                    "DELETE FROM attendance_records 
                     WHERE course_id = ? AND class_group_id = ? AND attendance_date = ? 
                     AND tutor_id = ? AND is_draft = TRUE",
                    [$courseId, $classGroupId, $attendanceDate, $tutorId]
                );
                
                Auth::logAction('delete', 'attendance_records', null, 
                    "Deleted draft attendance for course ID {$courseId} on {$attendanceDate}");
                
                $_SESSION['success'] = 'Draft attendance deleted successfully.';
                redirect('/tutor/attendance/drafts.php');
            } else {
                $error = 'Draft not found or already finalized.';
            }
        }
    }
}

// Handle finalize draft
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalize_draft'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $classGroupId = (int)($_POST['class_group_id'] ?? 0);
        $attendanceDate = $_POST['attendance_date'] ?? '';
        
        if ($courseId && $classGroupId && $attendanceDate) {
            $updated = $db->execute(
                "UPDATE attendance_records 
                 SET is_draft = FALSE, edited_at = CURRENT_TIMESTAMP, edited_by = ?
                 WHERE course_id = ? AND class_group_id = ? AND attendance_date = ? 
                 AND tutor_id = ? AND is_draft = TRUE",
                [$tutorId, $courseId, $classGroupId, $attendanceDate, $tutorId]
            );
            
            if ($updated > 0) {
                Auth::logAction('update', 'attendance_records', null, 
                    "Finalized draft attendance for course ID {$courseId} on {$attendanceDate}");
                
                $_SESSION['success'] = "Draft attendance finalized successfully ({$updated} records).";
                redirect('/tutor/attendance/drafts.php');
            } else {
                $error = 'No draft records found to finalize.';
            }
        }
    }
}

// Get tutor's assigned courses for filter dropdown
$assignedCourses = $db->fetchAll(
    "SELECT DISTINCT c.course_id, c.course_code, c.course_name 
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     WHERE ca.tutor_id = ? AND ca.status = 'active'
     ORDER BY c.course_name",
    [$tutorId]
);

// Build query for draft sessions
$where = ["ar.tutor_id = ?", "ar.is_draft = TRUE"];
$params = [$tutorId];

if ($courseFilter) {
    $where[] = "ar.course_id = ?";
    $params[] = $courseFilter;
}

if ($dateFrom) {
    $where[] = "ar.attendance_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $where[] = "ar.attendance_date <= ?";
    $params[] = $dateTo;
}

$whereClause = implode(' AND ', $where);

// Get sort order
$orderBy = match($sortBy) {
    'date_asc' => 'ar.attendance_date ASC',
    'course' => 'c.course_name ASC, ar.attendance_date DESC',
    'students' => 'student_count DESC',
    default => 'ar.attendance_date DESC',
};

// Get draft sessions (grouped by course + date)
$drafts = $db->fetchAll(
    "SELECT 
        ar.course_id,
        ar.class_group_id,
        ar.attendance_date,
        c.course_code,
        c.course_name,
        cg.class_group_name,
        COUNT(*) as student_count,
        MIN(ar.marked_at) as first_marked,
        MAX(ar.marked_at) as last_marked,
        SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN ar.attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN ar.attendance_status = 'late' THEN 1 ELSE 0 END) as late_count
     FROM attendance_records ar
     JOIN courses c ON ar.course_id = c.course_id
     JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
     WHERE {$whereClause}
     GROUP BY ar.course_id, ar.class_group_id, ar.attendance_date, 
              c.course_code, c.course_name, cg.class_group_name
     ORDER BY {$orderBy}",
    $params
);

// Get total students per class group for completion percentage
$classGroupCounts = [];
foreach ($drafts as $draft) {
    if (!isset($classGroupCounts[$draft['class_group_id']])) {
        $result = $db->fetchOne(
            "SELECT COUNT(*) as count FROM students 
             WHERE class_group_id = ? AND enrollment_status = 'active'",
            [$draft['class_group_id']]
        );
        $classGroupCounts[$draft['class_group_id']] = $result['count'] ?? 0;
    }
}

// Calculate statistics
$totalDrafts = count($drafts);
$totalStudentRecords = array_sum(array_column($drafts, 'student_count'));
$oldestDraft = $totalDrafts > 0 ? min(array_column($drafts, 'attendance_date')) : null;

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/tutor-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
            
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Manage your incomplete attendance records</p>
                </div>
                <div class="page-header-actions">
                    <a href="/tutor/attendance/mark.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Mark New Attendance
                    </a>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success" id="successAlert">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" id="errorAlert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="grid-3 mb-24">
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-card-value"><?= $totalDrafts ?></div>
                    <div class="stat-card-label">Draft Sessions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalStudentRecords) ?></div>
                    <div class="stat-card-label">Student Records</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-secondary">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="stat-card-value">
                        <?= $oldestDraft ? date('M d', strtotime($oldestDraft)) : 'N/A' ?>
                    </div>
                    <div class="stat-card-label">Oldest Draft</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="content-card mb-24">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-filter"></i> Filters
                    </h2>
                    <a href="/tutor/attendance/drafts.php" class="btn btn-ghost btn-sm">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
                <div class="card-body">
                    <form method="GET" class="filter-form">
                        <div class="grid-4 gap-16">
                            <div class="form-group">
                                <label class="form-label">Course</label>
                                <select name="course_id" class="form-select">
                                    <option value="">All Courses</option>
                                    <?php foreach ($assignedCourses as $course): ?>
                                        <option value="<?= $course['course_id'] ?>" <?= $courseFilter == $course['course_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Date From</label>
                                <input type="date" name="date_from" class="form-input" 
                                       value="<?= htmlspecialchars($dateFrom) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Date To</label>
                                <input type="date" name="date_to" class="form-input" 
                                       value="<?= htmlspecialchars($dateTo) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Sort By</label>
                                <select name="sort" class="form-select">
                                    <option value="date_desc" <?= $sortBy === 'date_desc' ? 'selected' : '' ?>>Newest First</option>
                                    <option value="date_asc" <?= $sortBy === 'date_asc' ? 'selected' : '' ?>>Oldest First</option>
                                    <option value="course" <?= $sortBy === 'course' ? 'selected' : '' ?>>Course Name</option>
                                    <option value="students" <?= $sortBy === 'students' ? 'selected' : '' ?>>Student Count</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions mt-16">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Drafts List -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-list"></i> Draft Attendance Records
                    </h2>
                    <span class="badge badge-warning"><?= $totalDrafts ?> draft(s)</span>
                </div>
                
                <?php if (empty($drafts)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="empty-state-title">No Draft Attendance</h3>
                        <p class="empty-state-text">You don't have any incomplete attendance records. Great job!</p>
                        <a href="/tutor/attendance/mark.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Mark Attendance
                        </a>
                    </div>
                <?php else: ?>
                    <div class="draft-list">
                        <?php foreach ($drafts as $draft): 
                            $totalInClass = $classGroupCounts[$draft['class_group_id']] ?? 0;
                            $completionPct = $totalInClass > 0 
                                ? round(($draft['student_count'] / $totalInClass) * 100) 
                                : 0;
                            $daysSinceMark = floor((time() - strtotime($draft['first_marked'])) / 86400);
                        ?>
                            <div class="draft-item">
                                <div class="draft-main">
                                    <div class="draft-info">
                                        <div class="draft-course">
                                            <span class="badge badge-primary"><?= htmlspecialchars($draft['course_code']) ?></span>
                                            <span class="draft-course-name"><?= htmlspecialchars($draft['course_name']) ?></span>
                                        </div>
                                        <div class="draft-meta">
                                            <span><i class="fas fa-users"></i> <?= htmlspecialchars($draft['class_group_name']) ?></span>
                                            <span><i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($draft['attendance_date'])) ?></span>
                                            <span><i class="fas fa-clock"></i> <?= $daysSinceMark ?> day(s) ago</span>
                                        </div>
                                    </div>
                                    
                                    <div class="draft-stats">
                                        <div class="draft-stat">
                                            <span class="stat-value"><?= $draft['student_count'] ?>/<?= $totalInClass ?></span>
                                            <span class="stat-label">Students</span>
                                        </div>
                                        <div class="draft-stat">
                                            <span class="stat-value text-success"><?= $draft['present_count'] ?></span>
                                            <span class="stat-label">Present</span>
                                        </div>
                                        <div class="draft-stat">
                                            <span class="stat-value text-danger"><?= $draft['absent_count'] ?></span>
                                            <span class="stat-label">Absent</span>
                                        </div>
                                        <div class="draft-stat">
                                            <span class="stat-value text-warning"><?= $draft['late_count'] ?></span>
                                            <span class="stat-label">Late</span>
                                        </div>
                                    </div>
                                    
                                    <div class="draft-progress">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?= $completionPct ?>%"></div>
                                        </div>
                                        <span class="progress-label"><?= $completionPct ?>% complete</span>
                                    </div>
                                </div>
                                
                                <div class="draft-actions">
                                    <a href="/tutor/attendance/mark.php?course_id=<?= $draft['course_id'] ?>&class_group_id=<?= $draft['class_group_id'] ?>&date=<?= $draft['attendance_date'] ?>" 
                                       class="btn btn-primary btn-sm" title="Continue marking">
                                        <i class="fas fa-edit"></i> Continue
                                    </a>
                                    
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Finalize this draft? This will mark the attendance as complete.');">
                                        <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                        <input type="hidden" name="course_id" value="<?= $draft['course_id'] ?>">
                                        <input type="hidden" name="class_group_id" value="<?= $draft['class_group_id'] ?>">
                                        <input type="hidden" name="attendance_date" value="<?= $draft['attendance_date'] ?>">
                                        <button type="submit" name="finalize_draft" class="btn btn-success btn-sm" title="Finalize">
                                            <i class="fas fa-check"></i> Finalize
                                        </button>
                                    </form>
                                    
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Delete this draft? This action cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                        <input type="hidden" name="course_id" value="<?= $draft['course_id'] ?>">
                                        <input type="hidden" name="class_group_id" value="<?= $draft['class_group_id'] ?>">
                                        <input type="hidden" name="attendance_date" value="<?= $draft['attendance_date'] ?>">
                                        <button type="submit" name="delete_draft" class="btn btn-danger btn-sm" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <style>
        .mb-24 { margin-bottom: 24px; }
        .mt-16 { margin-top: 16px; }
        .gap-16 { gap: 16px; }
        
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        
        @media (max-width: 1024px) {
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
        }
        
        @media (max-width: 768px) {
            .grid-3 { grid-template-columns: 1fr; }
            .grid-4 { grid-template-columns: 1fr; }
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 24px;
        }
        
        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: var(--color-success-light, #d4edda);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .empty-state-icon i {
            font-size: 36px;
            color: var(--color-success);
        }
        
        .empty-state-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .empty-state-text {
            color: var(--color-gray-500);
            margin-bottom: 24px;
        }
        
        .draft-list {
            display: flex;
            flex-direction: column;
        }
        
        .draft-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid var(--color-border);
            gap: 24px;
        }
        
        .draft-item:last-child {
            border-bottom: none;
        }
        
        .draft-item:hover {
            background: var(--color-gray-50);
        }
        
        .draft-main {
            display: flex;
            align-items: center;
            gap: 32px;
            flex: 1;
        }
        
        .draft-info {
            min-width: 280px;
        }
        
        .draft-course {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        
        .draft-course-name {
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .draft-meta {
            display: flex;
            gap: 16px;
            font-size: 13px;
            color: var(--color-gray-500);
        }
        
        .draft-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .draft-stats {
            display: flex;
            gap: 24px;
        }
        
        .draft-stat {
            text-align: center;
        }
        
        .draft-stat .stat-value {
            display: block;
            font-size: 18px;
            font-weight: 600;
            color: var(--color-gray-800);
        }
        
        .draft-stat .stat-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--color-gray-500);
        }
        
        .text-success { color: var(--color-success); }
        .text-danger { color: var(--color-danger); }
        .text-warning { color: var(--color-warning); }
        
        .draft-progress {
            min-width: 150px;
        }
        
        .progress-bar {
            height: 8px;
            background: var(--color-gray-200);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 4px;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--color-primary);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .progress-label {
            font-size: 12px;
            color: var(--color-gray-500);
        }
        
        .draft-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        
        .inline-form {
            display: inline;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-start;
        }
        
        @media (max-width: 1200px) {
            .draft-item {
                flex-direction: column;
                align-items: stretch;
            }
            
            .draft-main {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }
            
            .draft-stats {
                justify-content: space-around;
            }
            
            .draft-actions {
                justify-content: flex-end;
                padding-top: 16px;
                border-top: 1px solid var(--color-border);
            }
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>
