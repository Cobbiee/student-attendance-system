<?php
/**
 * Edit Attendance Record
 * Modify attendance within the lock period
 * SAKOLA-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Edit Attendance';
$errors = [];
$db = Database::getInstance();
$tutorId = Auth::id();

$attendanceId = (int)($_GET['id'] ?? 0);
if (empty($attendanceId)) {
    $_SESSION['error'] = 'Invalid attendance record ID.';
    header('Location: history.php');
    exit;
}

$record = $db->fetchOne(
    "SELECT ar.*, s.student_number, CONCAT(s.first_name, ' ', s.last_name) as student_name, 
     c.course_code, c.course_name, cg.class_group_name
     FROM attendance_records ar
     JOIN students s ON ar.student_id = s.student_id
     JOIN courses c ON ar.course_id = c.course_id
     JOIN class_groups cg ON ar.class_group_id = cg.class_group_id
     WHERE ar.attendance_id = ? AND ar.tutor_id = ?", [$attendanceId, $tutorId]
);

if (!$record) {
    $_SESSION['error'] = 'Attendance record not found.';
    header('Location: history.php');
    exit;
}

$lockRule = $db->fetchOne("SELECT lock_period_hours FROM attendance_rules WHERE rule_id = 1");
$lockPeriodHours = $lockRule['lock_period_hours'] ?? 24;
$markedTime = strtotime($record['marked_at']);
$hoursSinceMarked = (time() - $markedTime) / 3600;
$isLocked = $record['is_locked'] || $hoursSinceMarked > $lockPeriodHours;

if ($isLocked) {
    $_SESSION['error'] = 'This record is locked and cannot be edited.';
    header('Location: history.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $attendanceStatus = trim($_POST['attendance_status'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        if (empty($attendanceStatus) || !in_array($attendanceStatus, ['present', 'absent', 'late'])) {
            $errors[] = 'Please select a valid attendance status.';
        }

        if (empty($errors)) {
            try {
                $db->execute("UPDATE attendance_records SET attendance_status = ?, remarks = ?, edited_at = CURRENT_TIMESTAMP, edited_by = ? WHERE attendance_id = ?",
                    [$attendanceStatus, $remarks, $tutorId, $attendanceId]);
                Auth::logAction('update', 'attendance_records', $attendanceId, "Edited attendance for {$record['student_number']} on {$record['attendance_date']}");
                $_SESSION['success'] = 'Attendance record updated successfully!';
                header('Location: history.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Failed to update attendance record.';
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
        /* Status Radio Button Styles */
        .status-radio-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: var(--space-16);
            margin-top: var(--space-12);
        }
        
        .status-radio-option {
            position: relative;
        }
        
        .status-radio-option input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .status-radio-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--space-8);
            padding: var(--space-24);
            border: 2px solid var(--color-border);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: all var(--duration-normal) var(--ease-out);
            background: var(--color-white);
            min-height: 140px;
            justify-content: center;
        }
        
        .status-radio-label:hover {
            border-color: var(--color-primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .status-radio-option input:checked + .status-radio-label {
            border-color: var(--color-primary);
            background: var(--color-primary-pale);
            box-shadow: var(--shadow-sm);
        }
        
        .status-radio-option.present input:checked + .status-radio-label {
            border-color: var(--color-success);
            background: var(--color-success-light);
        }
        
        .status-radio-option.absent input:checked + .status-radio-label {
            border-color: var(--color-error);
            background: var(--color-error-light);
        }
        
        .status-radio-option.late input:checked + .status-radio-label {
            border-color: var(--color-warning);
            background: var(--color-warning-light);
        }
        
        .status-radio-icon {
            font-size: var(--font-size-32);
        }
        
        .status-radio-success {
            color: var(--color-success);
        }
        
        .status-radio-error {
            color: var(--color-error);
        }
        
        .status-radio-warning {
            color: var(--color-warning);
        }
        
        .no-margin {
            margin: 0;
        }
        
        .alert-warning {
            margin-bottom: var(--space-24);
        }
        
        .status-radio-text {
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-14);
            color: var(--color-text-primary);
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
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .status-radio-group {
                grid-template-columns: 1fr;
            }
            
            .grid-4 {
                grid-template-columns: 1fr;
            }
        }
        
        /* Alert Animations */
        .alert {
            transition: opacity var(--duration-slow) var(--ease-out);
        }
        
        /* Stat Card Responsive */
        @media (max-width: 1024px) {
            .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 640px) {
            .status-radio-group {
                grid-template-columns: 1fr;
            }
            
            .grid-4 {
                grid-template-columns: 1fr;
            }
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
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Modify attendance record within lock period</p>
                </div>
                <div class="page-header-actions">
                    <a href="history.php" class="btn btn-secondary">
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

            <!-- Record Details -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Record Details
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid-4" style="gap: var(--space-16);">
                        <div class="stat-card">
                            <div class="stat-card-icon stat-card-icon-info">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="stat-card-value"><?= date('M d, Y', strtotime($record['attendance_date'])) ?></div>
                            <div class="stat-card-label">Date</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-icon stat-card-icon-primary">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div class="stat-card-value"><?= htmlspecialchars($record['course_code']) ?></div>
                            <div class="stat-card-label"><?= htmlspecialchars($record['course_name']) ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-icon stat-card-icon-success">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="stat-card-value"><?= htmlspecialchars($record['student_name']) ?></div>
                            <div class="stat-card-label"><?= htmlspecialchars($record['student_number']) ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-icon stat-card-icon-warning">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-card-value"><?= round($lockPeriodHours - $hoursSinceMarked, 1) ?>h</div>
                            <div class="stat-card-label">Time Remaining</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Form -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-edit"></i>
                        Edit Attendance Status
                    </h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>This record will be locked in <strong><?= round($lockPeriodHours - $hoursSinceMarked, 1) ?> hours</strong>.</span>
                    </div>

                    <form method="POST" id="editForm">
                        <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-flag"></i> Attendance Status *
                            </label>
                            <div class="status-radio-group">
                                <div class="status-radio-option present">
                                    <input type="radio" id="present" name="attendance_status" value="present" <?= ($_POST['attendance_status'] ?? $record['attendance_status']) === 'present' ? 'checked' : '' ?> required>
                                    <label for="present" class="status-radio-label">
                                        <span class="status-radio-icon status-radio-success"><i class="fas fa-check-circle"></i></span>
                                        <span class="status-radio-text">Present</span>
                                    </label>
                                </div>
                                <div class="status-radio-option absent">
                                    <input type="radio" id="absent" name="attendance_status" value="absent" <?= ($_POST['attendance_status'] ?? $record['attendance_status']) === 'absent' ? 'checked' : '' ?>>
                                    <label for="absent" class="status-radio-label">
                                        <span class="status-radio-icon status-radio-error"><i class="fas fa-times-circle"></i></span>
                                        <span class="status-radio-text">Absent</span>
                                    </label>
                                </div>
                                <div class="status-radio-option late">
                                    <input type="radio" id="late" name="attendance_status" value="late" <?= ($_POST['attendance_status'] ?? $record['attendance_status']) === 'late' ? 'checked' : '' ?>>
                                    <label for="late" class="status-radio-label">
                                        <span class="status-radio-icon status-radio-warning"><i class="fas fa-clock"></i></span>
                                        <span class="status-radio-text">Late</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="remarks">
                                <i class="fas fa-comment"></i> Remarks (Optional)
                            </label>
                            <textarea id="remarks" name="remarks" class="form-input" rows="3" placeholder="Add any additional notes or comments..."><?= htmlspecialchars($_POST['remarks'] ?? $record['remarks'] ?? '') ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-save"></i> Update Attendance
                            </button>
                            <a href="history.php" class="btn btn-ghost">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($record['edited_at']): ?>
            <!-- Edit History -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-history"></i>
                        Edit History
                    </h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-info no-margin">
                        <i class="fas fa-info-circle"></i>
                        <span>Last edited on <strong><?= date('M d, Y \a\t H:i', strtotime($record['edited_at'])) ?></strong></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss error alert
            const errorAlert = document.getElementById('errorAlert');
            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.style.opacity = '0';
                    setTimeout(() => errorAlert.remove(), 300);
                }, 6000);
            }
            
            // Form submission loading state
            const submitBtn = document.getElementById('submitBtn');
            const editForm = document.getElementById('editForm');
            if (editForm && submitBtn) {
                editForm.addEventListener('submit', function(e) {
                    // Check if a status is selected
                    const radios = document.querySelectorAll('input[name="attendance_status"]:checked');
                    if (radios.length === 0) {
                        e.preventDefault();
                        alert('Please select an attendance status.');
                        return;
                    }
                    
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                    submitBtn.disabled = true;
                });
            }
            
            // Keyboard shortcut: Ctrl+S to save
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    if (submitBtn) submitBtn.click();
                }
            });
        });
    </script>
</body>
</html>
