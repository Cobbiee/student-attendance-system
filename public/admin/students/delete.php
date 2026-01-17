<?php
/**
 * Delete Student
 * Student deletion with confirmation and cascade handling
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();
$studentId = $_GET['id'] ?? null;

if (!$studentId) {
    $_SESSION['error'] = 'No student specified.';
    redirect('/admin/students.php');
}

// Fetch student details
$student = $db->fetchOne(
    "SELECT s.*, CONCAT(s.first_name, ' ', s.last_name) AS full_name,
            p.programme_name, l.level_name, cg.class_group_name
     FROM students s
     LEFT JOIN programmes p ON s.programme_id = p.programme_id
     LEFT JOIN levels l ON s.level_id = l.level_id
     LEFT JOIN class_groups cg ON s.class_group_id = cg.class_group_id
     WHERE s.student_id = ?",
    [$studentId]
);

if (!$student) {
    $_SESSION['error'] = 'Student not found.';
    redirect('/admin/students.php');
}

// Get related records count
$attendanceCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM attendance_records WHERE student_id = ?",
    [$studentId]
)['count'] ?? 0;

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect('/admin/students/delete.php?id=' . $studentId);
    }

    $deleteType = $_POST['delete_type'] ?? 'soft';
    
    try {
        $fullName = $student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name']);
        if ($deleteType === 'hard') {
            // Hard delete - remove all related records first
            $db->query("DELETE FROM attendance_records WHERE student_id = ?", [$studentId]);
            $db->query("DELETE FROM students WHERE student_id = ?", [$studentId]);
            
            $_SESSION['success'] = "Student '{$fullName}' and all related records have been permanently deleted.";
        } else {
            // Soft delete - change status to withdrawn
            $db->query(
                "UPDATE students SET enrollment_status = 'withdrawn', updated_at = NOW() WHERE student_id = ?",
                [$studentId]
            );
            
            $_SESSION['success'] = "Student '{$fullName}' has been marked as withdrawn.";
        }
        
        redirect('/admin/students.php');
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete student: ' . $e->getMessage();
        redirect('/admin/students/delete.php?id=' . $studentId);
    }
}

// Generate CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pageTitle = 'Delete Student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
        
        <main class="main-content">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="/admin/dashboard.php" class="breadcrumb-item">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                <a href="/admin/students.php" class="breadcrumb-item">Students</a>
                <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                <span class="breadcrumb-item active">Delete Student</span>
            </nav>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-user-times"></i>
                        Delete Student
                    </h1>
                    <p class="page-subtitle">Remove or deactivate student record</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/students.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Students
                    </a>
                </div>
            </div>

            <div class="delete-container">
                <!-- Warning Card -->
                <div class="warning-card">
                    <div class="warning-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2 class="warning-title">Confirm Deletion</h2>
                    <p class="warning-text">
                        You are about to delete the following student. This action may be irreversible depending on the delete type you choose.
                    </p>
                </div>

                <!-- Student Info Card -->
                <div class="student-info-card">
                    <div class="student-avatar-large">
                        <?= strtoupper(substr($student['full_name'] ?? $student['first_name'] ?? '', 0, 1)) ?>
                    </div>
                    <div class="student-details">
                        <h3 class="student-name"><?= htmlspecialchars($student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name'])) ?></h3>
                        <p class="student-id"><?= htmlspecialchars($student['student_number']) ?></p>
                        
                        <div class="student-meta">
                            <?php if ($student['programme_name']): ?>
                                <span class="meta-item">
                                    <i class="fas fa-graduation-cap"></i>
                                    <?= htmlspecialchars($student['programme_name']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($student['level_name']): ?>
                                <span class="meta-item">
                                    <i class="fas fa-layer-group"></i>
                                    <?= htmlspecialchars($student['level_name']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($student['class_group_name']): ?>
                                <span class="meta-item">
                                    <i class="fas fa-users"></i>
                                    <?= htmlspecialchars($student['class_group_name']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="status-badge status-<?= $student['enrollment_status'] ?>">
                            <i class="fas fa-circle"></i>
                            <?= ucfirst($student['enrollment_status']) ?>
                        </div>
                    </div>
                </div>

                <?php if ($attendanceCount > 0): ?>
                    <div class="related-records-card">
                        <h4><i class="fas fa-database"></i> Related Records</h4>
                        <p>This student has the following associated data:</p>
                        <ul class="records-list">
                            <li>
                                <span class="record-count"><?= number_format($attendanceCount) ?></span>
                                <span class="record-label">Attendance Records</span>
                            </li>
                        </ul>
                        <p class="records-warning">
                            <i class="fas fa-info-circle"></i>
                            Choosing "Permanently Delete" will also remove these records.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Delete Form -->
                <form method="POST" class="delete-form" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="delete-options">
                        <h4>Choose Delete Type</h4>
                        
                        <label class="delete-option">
                            <input type="radio" name="delete_type" value="soft" checked>
                            <div class="option-content">
                                <div class="option-icon option-icon-soft">
                                    <i class="fas fa-user-slash"></i>
                                </div>
                                <div class="option-info">
                                    <span class="option-title">Mark as Withdrawn</span>
                                    <span class="option-desc">Change student status to "Withdrawn". The record will remain in the system but will be marked as inactive. This is reversible.</span>
                                </div>
                                <div class="option-check">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </label>
                        
                        <label class="delete-option">
                            <input type="radio" name="delete_type" value="hard">
                            <div class="option-content">
                                <div class="option-icon option-icon-hard">
                                    <i class="fas fa-trash-alt"></i>
                                </div>
                                <div class="option-info">
                                    <span class="option-title">Permanently Delete</span>
                                    <span class="option-desc">Completely remove the student and all related records from the database. This action cannot be undone.</span>
                                </div>
                                <div class="option-check">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Confirmation Input -->
                    <div class="confirmation-input" id="confirmationSection" style="display: none;">
                        <label class="form-label">
                            Type <strong><?= htmlspecialchars($student['student_number']) ?></strong> to confirm permanent deletion:
                        </label>
                        <input type="text" class="form-input" id="confirmInput" placeholder="Enter student number">
                    </div>

                    <div class="form-actions">
                        <a href="/admin/students.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-danger" id="deleteBtn">
                            <i class="fas fa-trash"></i> <span id="deleteBtnText">Mark as Withdrawn</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <script>
        const deleteOptions = document.querySelectorAll('input[name="delete_type"]');
        const confirmationSection = document.getElementById('confirmationSection');
        const confirmInput = document.getElementById('confirmInput');
        const deleteBtn = document.getElementById('deleteBtn');
        const deleteBtnText = document.getElementById('deleteBtnText');
        const deleteForm = document.getElementById('deleteForm');
        const studentNumber = '<?= htmlspecialchars($student['student_number']) ?>';

        deleteOptions.forEach(option => {
            option.addEventListener('change', function() {
                if (this.value === 'hard') {
                    confirmationSection.style.display = 'block';
                    deleteBtnText.textContent = 'Permanently Delete';
                    deleteBtn.disabled = true;
                    confirmInput.value = '';
                } else {
                    confirmationSection.style.display = 'none';
                    deleteBtnText.textContent = 'Mark as Withdrawn';
                    deleteBtn.disabled = false;
                }
            });
        });

        confirmInput?.addEventListener('input', function() {
            deleteBtn.disabled = this.value !== studentNumber;
        });

        deleteForm.addEventListener('submit', function(e) {
            const deleteType = document.querySelector('input[name="delete_type"]:checked').value;
            
            if (deleteType === 'hard') {
                if (confirmInput.value !== studentNumber) {
                    e.preventDefault();
                    alert('Please enter the correct student number to confirm deletion.');
                    return;
                }
                
                if (!confirm('Are you absolutely sure? This will permanently delete the student and all related records. This action CANNOT be undone.')) {
                    e.preventDefault();
                    return;
                }
            } else {
                if (!confirm('Are you sure you want to mark this student as withdrawn?')) {
                    e.preventDefault();
                    return;
                }
            }
        });
    </script>

    <style>
        .delete-container {
            max-width: 700px;
            margin: 0 auto;
        }

        .warning-card {
            background: linear-gradient(135deg, var(--color-warning-light) 0%, #FEF3C7 100%);
            border: 1px solid var(--color-warning);
            border-radius: var(--radius-lg);
            padding: var(--space-32);
            text-align: center;
            margin-bottom: var(--space-24);
        }

        .warning-icon {
            width: 64px;
            height: 64px;
            background: var(--color-warning);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--space-16);
        }

        .warning-icon i {
            font-size: 28px;
            color: white;
        }

        .warning-title {
            font-family: var(--font-family-heading);
            font-size: var(--font-size-24);
            color: var(--color-warning-dark);
            margin-bottom: var(--space-8);
        }

        .warning-text {
            color: var(--color-warning-dark);
            opacity: 0.9;
        }

        .student-info-card {
            background: white;
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            padding: var(--space-24);
            display: flex;
            align-items: center;
            gap: var(--space-20);
            margin-bottom: var(--space-24);
        }

        .student-avatar-large {
            width: 72px;
            height: 72px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--color-primary), var(--color-primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: var(--font-weight-bold);
            flex-shrink: 0;
        }

        .student-details {
            flex: 1;
        }

        .student-name {
            font-family: var(--font-family-heading);
            font-size: var(--font-size-20);
            color: var(--color-text-primary);
            margin-bottom: var(--space-4);
        }

        .student-id {
            font-family: 'SF Mono', Monaco, monospace;
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            margin-bottom: var(--space-12);
        }

        .student-meta {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-16);
            margin-bottom: var(--space-12);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: var(--space-6);
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .meta-item i {
            color: var(--color-text-tertiary);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            padding: var(--space-4) var(--space-12);
            border-radius: var(--radius-full);
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-medium);
        }

        .status-badge i { font-size: 6px; }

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

        .related-records-card {
            background: var(--color-gray-50);
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            padding: var(--space-20);
            margin-bottom: var(--space-24);
        }

        .related-records-card h4 {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-16);
            color: var(--color-text-primary);
            margin-bottom: var(--space-12);
        }

        .records-list {
            list-style: none;
            padding: 0;
            margin: var(--space-12) 0;
        }

        .records-list li {
            display: flex;
            align-items: center;
            gap: var(--space-12);
            padding: var(--space-12);
            background: white;
            border-radius: var(--radius-md);
            margin-bottom: var(--space-8);
        }

        .record-count {
            font-weight: var(--font-weight-bold);
            font-size: var(--font-size-18);
            color: var(--color-primary);
        }

        .record-label {
            color: var(--color-text-secondary);
        }

        .records-warning {
            display: flex;
            align-items: flex-start;
            gap: var(--space-8);
            color: var(--color-warning-dark);
            font-size: var(--font-size-13);
            margin-top: var(--space-12);
        }

        .delete-form {
            background: white;
            border: 1px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            padding: var(--space-24);
        }

        .delete-options h4 {
            font-size: var(--font-size-16);
            color: var(--color-text-primary);
            margin-bottom: var(--space-16);
        }

        .delete-option {
            display: block;
            cursor: pointer;
            margin-bottom: var(--space-12);
        }

        .delete-option input {
            position: absolute;
            opacity: 0;
        }

        .option-content {
            display: flex;
            align-items: center;
            gap: var(--space-16);
            padding: var(--space-16);
            border: 2px solid var(--color-border-light);
            border-radius: var(--radius-lg);
            transition: all var(--duration-normal);
        }

        .delete-option input:checked + .option-content {
            border-color: var(--color-primary);
            background: var(--color-primary-pale);
        }

        .delete-option input:checked + .option-content .option-check {
            opacity: 1;
        }

        .option-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .option-icon i { font-size: 20px; }

        .option-icon-soft {
            background: var(--color-warning-light);
            color: var(--color-warning-dark);
        }

        .option-icon-hard {
            background: var(--color-error-light);
            color: var(--color-error-dark);
        }

        .option-info { flex: 1; }

        .option-title {
            display: block;
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-4);
        }

        .option-desc {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
            line-height: 1.5;
        }

        .option-check {
            color: var(--color-primary);
            font-size: 20px;
            opacity: 0;
            transition: opacity var(--duration-fast);
        }

        .confirmation-input {
            margin-top: var(--space-24);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border-light);
        }

        .confirmation-input .form-label {
            margin-bottom: var(--space-8);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: var(--space-12);
            margin-top: var(--space-24);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border-light);
        }

        .btn-danger {
            background: var(--color-error);
            color: white;
        }

        .btn-danger:hover:not(:disabled) {
            background: var(--color-error-dark);
        }

        .btn-danger:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            margin-bottom: var(--space-24);
            font-size: var(--font-size-14);
        }

        .breadcrumb-item {
            color: var(--color-text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: var(--space-6);
        }

        .breadcrumb-item:hover:not(.active) {
            color: var(--color-primary);
        }

        .breadcrumb-item.active {
            color: var(--color-text-primary);
            font-weight: var(--font-weight-medium);
        }

        .breadcrumb-separator {
            color: var(--color-text-disabled);
            font-size: 10px;
        }
    </style>
</body>
</html>
