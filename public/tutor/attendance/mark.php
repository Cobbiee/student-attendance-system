<?php
/**
 * Mark Attendance
 * Core functionality for tutors to mark student attendance
 * SAKOLA-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Mark Attendance';
$db = Database::getInstance();
$tutorId = Auth::id();
$errors = [];
$success = false;
$students = [];

// Get tutor's assigned courses
$assignedCourses = $db->fetchAll(
    "SELECT ca.*, c.course_name, c.course_code, cg.class_group_name, cg.class_group_id
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
     WHERE ca.tutor_id = ? AND ca.status = 'active'
     ORDER BY c.course_name", [$tutorId]
);

// Handle form submission
$formAction = $_POST['form_action'] ?? '';
$isSubmitAttendance = isset($_POST['submit_attendance']) || $formAction === 'submit_attendance';
$isSaveDraft = isset($_POST['save_draft']) || $formAction === 'save_draft';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($isSubmitAttendance || $isSaveDraft)) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $classGroupId = (int)($_POST['class_group_id'] ?? 0);
        $attendanceDate = trim($_POST['attendance_date'] ?? '');
        $attendanceData = $_POST['attendance'] ?? [];
        $isDraft = $isSaveDraft ? true : false; // Ensure proper boolean for database
        
        // Validate required fields
        if ($courseId <= 0) {
            $errors[] = 'Invalid course selected.';
        }
        if ($classGroupId <= 0) {
            $errors[] = 'Invalid class group selected.';
        }
        if (empty($attendanceDate)) {
            $errors[] = 'Please select an attendance date.';
        }
        if (empty($attendanceData)) {
            $errors[] = 'Please mark attendance for at least one student.';
        }
        
        if (empty($errors)) {
            try {
                // Fetch locked records to skip them
                $existingLocked = $db->fetchAll(
                    "SELECT student_id FROM attendance_records 
                     WHERE course_id = ? AND attendance_date = ? AND is_locked = TRUE",
                    [$courseId, $attendanceDate]
                );
                $lockedStudentIds = array_column($existingLocked, 'student_id');
                
                $upsertRows = [];
                $recordCount = 0;
                $timestamp = date('Y-m-d H:i:s');
                
                foreach ($attendanceData as $studentId => $status) {
                    $studentId = (int)$studentId;
                    if (in_array($studentId, $lockedStudentIds)) continue;
                    
                    $remarks = trim($_POST['remarks'][$studentId] ?? '');
                    
                    $upsertRows[] = [
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                        'tutor_id' => $tutorId,
                        'class_group_id' => $classGroupId,
                        'attendance_date' => $attendanceDate,
                        'attendance_status' => $status,
                        'remarks' => $remarks,
                        'is_draft' => $isDraft ? 1 : 0,
                        'edited_at' => $timestamp,
                        'edited_by' => $tutorId
                    ];
                    $recordCount++;
                }
                
                if (!empty($upsertRows)) {
                    $db->beginTransaction();
                    
                    Performance::batchUpsert(
                        $db, 
                        'attendance_records',
                        ['student_id', 'course_id', 'tutor_id', 'class_group_id', 'attendance_date', 'attendance_status', 'remarks', 'is_draft', 'edited_at', 'edited_by'],
                        $upsertRows,
                        ['student_id', 'course_id', 'attendance_date'], // Conflict columns
                        ['attendance_status', 'remarks', 'is_draft', 'edited_at', 'edited_by'] // Update columns
                    );
                    
                    $db->commit();
                }
                
                // Invalidate dashboard caches after successful attendance submission
                Cache::delete("tutor_{$tutorId}_dashboard_stats");
                Cache::delete("admin_dashboard_stats");
                
                $actionType = $isDraft ? 'saved as draft' : 'marked';
                Auth::logAction($isDraft ? 'update' : 'create', 'attendance_records', null, ucfirst($actionType) . " attendance for $recordCount students in course ID $courseId on $attendanceDate");
                $_SESSION['success'] = "Attendance $actionType successfully for $recordCount students!" . ($isDraft ? ' You can complete it later.' : '');
                $success = true;
            } catch (Exception $e) {
                $db->rollback();
                error_log("Attendance submission error: " . $e->getMessage());
                $errors[] = 'Failed to save attendance: ' . $e->getMessage();
            }
        }
    }
}

// Load students
if (isset($_GET['course_id']) && isset($_GET['class_group_id'])) {
    $selectedCourse = (int)$_GET['course_id'];
    $selectedClassGroup = (int)$_GET['class_group_id'];
    $selectedDate = $_GET['date'] ?? date('Y-m-d');
    
    $verifyAccess = $db->fetchOne(
        "SELECT assignment_id FROM course_assignments 
         WHERE tutor_id = ? AND course_id = ? AND class_group_id = ? AND status = 'active'",
        [$tutorId, $selectedCourse, $selectedClassGroup]
    );
    
    if ($verifyAccess) {
        $students = $db->fetchAll(
            "SELECT s.*, CONCAT(s.first_name, ' ', s.last_name) as full_name 
             FROM students s 
             WHERE s.class_group_id = ? AND s.enrollment_status = 'active' 
             ORDER BY s.first_name, s.last_name",
            [$selectedClassGroup]
        );
        $existingAttendance = $db->fetchAll(
            "SELECT * FROM attendance_records 
             WHERE course_id = ? AND attendance_date = ?",
            [$selectedCourse, $selectedDate]
        );
        $attendanceMap = [];
        $hasDrafts = false;
        foreach ($existingAttendance as $att) {
            $attendanceMap[$att['student_id']] = $att;
            if (isset($att['is_draft']) && $att['is_draft']) {
                $hasDrafts = true;
            }
        }
    }
}

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
    <style>
        /* Attendance Grid Layout */
        .attendance-grid {
            display: grid;
            grid-template-columns: 2fr repeat(3, 80px) 2fr;
            gap: var(--space-12);
            align-items: center;
            padding: var(--space-16);
            border-bottom: 1px solid var(--color-border);
            transition: background var(--duration-fast) var(--ease-out);
        }
        
        .attendance-grid:hover {
            background: var(--color-gray-50);
        }
        
        .attendance-grid.header {
            background: var(--color-primary);
            color: var(--color-white);
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-14);
            position: sticky;
            top: 0;
            z-index: 10;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        
        .attendance-grid.header:hover {
            background: var(--color-primary);
        }
        
        /* Radio Controls */
        .radio-group {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .radio-group input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--color-primary);
            transition: transform var(--duration-fast) var(--ease-out);
        }
        
        .radio-group input[type="radio"]:hover {
            transform: scale(1.1);
        }
        
        .text-center {
            text-align: center;
        }
        
        /* Student Info */
        .student-info {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
        }
        
        .student-name {
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            font-size: var(--font-size-14);
        }
        
        .student-id {
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            font-family: var(--font-mono);
        }
        
        /* Floating Action Bar */
        .floating-actions {
            position: fixed;
            bottom: 0;
            left: 260px;
            right: 0;
            background: var(--color-white);
            box-shadow: var(--shadow-xl);
            padding: var(--space-16) var(--space-24);
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 100;
            border-top: 1px solid var(--color-border);
            transition: left var(--duration-normal) var(--ease-out);
        }
        
        .floating-actions-info {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            color: var(--color-text-secondary);
            font-size: var(--font-size-14);
        }
        
        .floating-actions-info i {
            color: var(--color-primary);
        }
        
        .floating-actions-info strong {
            color: var(--color-text-primary);
            font-weight: var(--font-weight-semibold);
        }
        
        .floating-actions-buttons {
            display: flex;
            gap: var(--space-12);
        }
        
        /* Sidebar Collapsed State */
        .sidebar.collapsed ~ .main-content .floating-actions {
            left: 80px;
        }
        
        /* Enhanced button styling */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-8);
            padding: var(--space-12) var(--space-20);
            font-family: var(--font-primary);
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-medium);
            line-height: 1;
            border-radius: var(--radius-lg);
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all var(--duration-normal) var(--ease-out);
            white-space: nowrap;
        }
        
        .btn:active {
            transform: scale(0.98);
        }
        
        .btn-primary {
            background: var(--color-primary);
            color: var(--color-white);
        }
        
        .btn-primary:hover {
            background: var(--color-primary-dark);
            color: var(--color-white);
        }
        
        .btn-secondary {
            background: var(--color-gray-100);
            color: var(--color-text-primary);
            border: 1px solid var(--color-border);
        }
        
        .btn-secondary:hover {
            background: var(--color-gray-200);
            color: var(--color-text-primary);
        }
        
        .btn-success {
            background: var(--color-success);
            color: var(--color-white);
        }
        
        .btn-success:hover {
            background: var(--color-success-dark);
            color: var(--color-white);
        }
        
        .btn-warning {
            background: var(--color-warning);
            color: var(--color-white);
        }
        
        .btn-warning:hover {
            background: var(--color-warning-dark);
            color: var(--color-white);
        }
        
        .btn-danger {
            background: var(--color-error);
            color: var(--color-white);
        }
        
        .btn-danger:hover {
            background: var(--color-error-dark);
            color: var(--color-white);
        }
        
        .btn-ghost {
            background: transparent;
            color: var(--color-text-secondary);
        }
        
        .btn-ghost:hover {
            background: var(--color-gray-100);
            color: var(--color-text-primary);
        }
        
        .btn-sm {
            padding: var(--space-8) var(--space-16);
            font-size: var(--font-size-13);
        }
        
        .btn-lg {
            padding: var(--space-16) var(--space-24);
            font-size: var(--font-size-16);
        }
        
        .btn-block {
            width: 100%;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .floating-actions {
                left: 80px;
            }
        }
        
        @media (max-width: 768px) {
            .floating-actions {
                left: 0;
                padding: var(--space-12) var(--space-16);
                flex-direction: column;
                gap: var(--space-12);
            }
            
            .floating-actions-info,
            .floating-actions-buttons {
                width: 100%;
                justify-content: center;
            }
            
            .attendance-grid {
                grid-template-columns: 1fr;
                gap: var(--space-8);
                padding: var(--space-12);
            }
            
            .attendance-grid.header {
                display: none;
            }
            
            .radio-group {
                justify-content: flex-start;
                gap: var(--space-16);
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/tutor-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
            
            <div style="padding-bottom: 100px;">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-content">
                        <h1 class="page-title">
                            <i class="fas fa-user-check"></i>
                            <?= htmlspecialchars($pageTitle) ?>
                        </h1>
                        <p class="page-subtitle">Record student attendance for your assigned courses</p>
                    </div>
                    <div class="page-header-actions">
                        <a href="/tutor/dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" id="errorAlert">
                        <?php foreach ($errors as $e): ?>
                            <p><?= htmlspecialchars($e) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($success && isset($_SESSION['success'])): ?>
                    <div class="alert alert-success" id="successAlert">
                        <?= htmlspecialchars($_SESSION['success'] ?? '') ?>
                    </div>
                <?php endif; ?>

                <!-- Course Selection -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-filter"></i>
                            Select Course and Date
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="GET" id="filterForm">
                            <div class="grid-3" style="gap: var(--space-16);">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-book"></i> Course *
                                    </label>
                                    <select name="course_id" class="form-select" required onchange="updateClassGroups(this)">
                                        <option value="">Select Course</option>
                                        <?php foreach ($assignedCourses as $c): ?>
                                            <option value="<?= $c['course_id'] ?>" 
                                                    data-class-group="<?= $c['class_group_id'] ?>" 
                                                    <?= isset($_GET['course_id']) && $_GET['course_id'] == $c['course_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['course_code'] . ' - ' . $c['course_name'] . ' (' . $c['class_group_name'] . ')') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" name="class_group_id" id="class_group_id" value="<?= $_GET['class_group_id'] ?? '' ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-calendar-day"></i> Date *
                                    </label>
                                    <input type="date" name="date" class="form-input" 
                                           value="<?= htmlspecialchars($_GET['date'] ?? date('Y-m-d')) ?>" 
                                           max="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="form-group" style="display: flex; align-items: flex-end;">
                                    <button type="submit" class="btn btn-primary btn-block" id="loadStudentsBtn">
                                        <i class="fas fa-users"></i> Load Students
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            <?php if (!empty($students)): ?>
            <form method="POST" id="attendanceForm">
                <?= csrf_field() ?>
                <input type="hidden" name="course_id" value="<?= $selectedCourse ?>">
                <input type="hidden" name="class_group_id" value="<?= $selectedClassGroup ?>">
                <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selectedDate) ?>">
                <input type="hidden" name="form_action" id="form_action" value="">
                
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-clipboard-check"></i>
                            Mark Attendance
                            <?php if (isset($hasDrafts) && $hasDrafts): ?>
                                <span class="badge badge-warning" style="margin-left: 8px;">
                                    <i class="fas fa-edit"></i> Draft Mode
                                </span>
                            <?php endif; ?>
                        </h2>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <span class="badge badge-info"><?= count($students) ?> students</span>
                            <button type="button" class="btn btn-success btn-sm" onclick="markAll('present')">
                                <i class="fas fa-check"></i> All Present
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="markAll('absent')">
                                <i class="fas fa-times"></i> All Absent
                            </button>
                        </div>
                    </div>
                    <div class="card-body card-body-flush">
                        <div style="max-height: 60vh; overflow-y: auto;">
                            <div class="attendance-grid header">
                                <div>Student</div>
                                <div class="text-center">Present</div>
                                <div class="text-center">Absent</div>
                                <div class="text-center">Late</div>
                                <div>Remarks</div>
                            </div>
                            <?php foreach ($students as $s): 
                                $existing = $attendanceMap[$s['student_id']] ?? null;
                                $currentStatus = $existing ? $existing['attendance_status'] : 'present';
                                $isLocked = $existing && $existing['is_locked'];
                            ?>
                            <div class="attendance-grid">
                                <div class="student-info">
                                    <span class="student-name"><?= htmlspecialchars($s['full_name']) ?></span>
                                    <span class="student-id"><?= htmlspecialchars($s['student_number']) ?></span>
                                    <?php if ($isLocked): ?><span class="badge badge-warning">Locked</span><?php endif; ?>
                                </div>
                                <div class="radio-group text-center">
                                    <input type="radio" name="attendance[<?= $s['student_id'] ?>]" value="present" <?= $currentStatus === 'present' ? 'checked' : '' ?> <?= $isLocked ? 'disabled' : '' ?> aria-label="Mark as present">
                                </div>
                                <div class="radio-group text-center">
                                    <input type="radio" name="attendance[<?= $s['student_id'] ?>]" value="absent" <?= $currentStatus === 'absent' ? 'checked' : '' ?> <?= $isLocked ? 'disabled' : '' ?> aria-label="Mark as absent">
                                </div>
                                <div class="radio-group text-center">
                                    <input type="radio" name="attendance[<?= $s['student_id'] ?>]" value="late" <?= $currentStatus === 'late' ? 'checked' : '' ?> <?= $isLocked ? 'disabled' : '' ?> aria-label="Mark as late">
                                </div>
                                <div>
                                    <input type="text" name="remarks[<?= $s['student_id'] ?>]" class="form-input" placeholder="Optional remarks" value="<?= htmlspecialchars($existing['remarks'] ?? '') ?>" <?= $isLocked ? 'disabled' : '' ?>>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="floating-actions">
                    <div class="floating-actions-info">
                        <i class="fas fa-users"></i>
                        <span>Total: <strong><?= count($students) ?></strong> students</span>
                    </div>
                    <div class="floating-actions-buttons">
                        <a href="/tutor/dashboard.php" class="btn btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" name="save_draft" value="1" class="btn btn-warning" id="draftBtn">
                            <i class="fas fa-save"></i> Save as Draft
                        </button>
                        <button type="submit" name="submit_attendance" value="1" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-check-circle"></i> Submit Attendance
                        </button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        function updateClassGroups(select) {
            const option = select.options[select.selectedIndex];
            document.getElementById('class_group_id').value = option.getAttribute('data-class-group');
        }
        
        function markAll(status) {
            document.querySelectorAll('input[type="radio"][value="' + status + '"]').forEach(r => { 
                if (!r.disabled) r.checked = true; 
            });
        }
        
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
            
            // Load students button loading state
            const loadBtn = document.getElementById('loadStudentsBtn');
            const filterForm = document.getElementById('filterForm');
            if (filterForm && loadBtn) {
                filterForm.addEventListener('submit', function() {
                    loadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    loadBtn.disabled = true;
                });
            }
            
            // Submit form loading state
            const submitBtn = document.getElementById('submitBtn');
            const draftBtn = document.getElementById('draftBtn');
            const attendanceForm = document.getElementById('attendanceForm');
            if (attendanceForm) {
                attendanceForm.addEventListener('submit', function(e) {
                    // Check if at least one attendance is marked
                    const radios = document.querySelectorAll('input[type="radio"]:checked');
                    if (radios.length === 0) {
                        e.preventDefault();
                        alert('Please mark attendance for at least one student.');
                        return;
                    }
                    
                    // Determine which button was clicked and set hidden field
                    const clickedButton = e.submitter;
                    const formAction = document.getElementById('form_action');
                    
                    if (clickedButton === submitBtn) {
                        if (formAction) formAction.value = 'submit_attendance';
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                        submitBtn.disabled = true;
                        if (draftBtn) draftBtn.disabled = true;
                    } else if (clickedButton === draftBtn) {
                        if (formAction) formAction.value = 'save_draft';
                        draftBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving Draft...';
                        draftBtn.disabled = true;
                        if (submitBtn) submitBtn.disabled = true;
                    }
                });
            }
            
            // Add keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey || e.metaKey) {
                    if (e.key === 's') {
                        e.preventDefault();
                        if (submitBtn) submitBtn.click();
                    }
                }
            });
        });
    </script>
    
    <style>
        /* Alert Animations */
        .alert {
            transition: opacity var(--duration-slow) var(--ease-out);
        }
        
        /* Enhanced Table Cell Styles */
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
            .grid-3 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .grid-3 {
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
            gap: var(--space-8);
            align-self: center;
        }
        
        .section-header {
            margin: var(--space-32) 0 var(--space-16);
        }
        
        .section-title {
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0 0 var(--space-8);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: var(--space-16);
            border-bottom: 1px solid var(--color-border);
        }
        
        .card-title {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-16);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-16);
            padding-bottom: var(--space-8);
            border-bottom: 1px solid var(--color-border);
        }
        
        .table-title {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-16);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0;
        }
        
        /* Enhanced stat card styling */
        .stat-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }
        
        .stat-card-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--border-radius-medium);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: var(--space-8);
        }
        
        .stat-card-icon-primary { background-color: var(--color-primary-light); color: var(--color-primary); }
        .stat-card-icon-success { background-color: var(--color-success-light); color: var(--color-success); }
        .stat-card-icon-info { background-color: var(--color-info-light); color: var(--color-info); }
        
        .stat-card-value {
            font-size: var(--font-size-24);
            font-weight: var(--font-weight-bold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-4);
        }
        
        .stat-card-label {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
        }
        
        /* Enhanced button styling */
        .btn-sm {
            padding: var(--space-4) var(--space-12);
            font-size: var(--font-size-14);
        }
        
        /* Filter form enhancements */
        .form-group {
            margin-bottom: 0; /* Since using grid, remove bottom margin */
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: var(--space-4);
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-4);
            color: var(--color-text-primary);
        }
        
        .form-select {
            padding: var(--space-8) var(--space-32) var(--space-8) var(--space-12);
        }
        
        /* Table enhancements */
        .table-actions {
            display: flex;
            gap: var(--space-8);
            justify-content: flex-start;
        }
        
        .table-empty {
            text-align: center;
            padding: var(--space-48) var(--space-24);
            color: var(--color-text-tertiary);
        }
        
        .table-empty-icon {
            font-size: var(--font-size-48);
            margin-bottom: var(--space-16);
            color: var(--color-text-tertiary);
        }
        
        .table-empty-title {
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            margin-bottom: var(--space-8);
            color: var(--color-text-secondary);
        }
        
        .table-empty-text {
            font-size: var(--font-size-14);
            color: var(--color-text-tertiary);
        }
        
        /* Alert enhancements */
        .alert {
            transition: opacity var(--duration-slow) var(--ease-out);
            margin-bottom: var(--space-16);
        }
        
        /* Grid Responsive Overrides */
        @media (max-width: 768px) {
            .grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
