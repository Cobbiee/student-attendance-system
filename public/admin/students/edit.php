<?php
/**
 * Edit Student
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();
$studentModel = new Student();

// Get student ID
$studentId = $_GET['id'] ?? null;

if (!$studentId) {
    $_SESSION['error'] = 'No student ID provided.';
    redirect('/admin/students.php');
}

// Get student data
$student = $studentModel->getWithDetails($studentId);

if (!$student) {
    $_SESSION['error'] = 'Student not found.';
    redirect('/admin/students.php');
}

$pageTitle = 'Edit Student';
$errors = [];

// Get dropdown data
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");
$classGroups = $db->fetchAll("SELECT * FROM class_groups WHERE status = 'active' ORDER BY class_group_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $studentNumber = strtoupper(sanitize($_POST['student_number'] ?? ''));
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName = sanitize($_POST['last_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phoneNumber = sanitize($_POST['phone_number'] ?? '');
        $programmeId = (int)($_POST['programme_id'] ?? 0);
        $levelId = (int)($_POST['level_id'] ?? 0);
        $classGroupId = (int)($_POST['class_group_id'] ?? 0);
        $enrollmentDate = $_POST['enrollment_date'] ?? '';
        $enrollmentStatus = $_POST['enrollment_status'] ?? 'active';
        
        // Validation
        if (empty($studentNumber)) {
            $errors[] = 'Student number is required.';
        }
        
        if (empty($firstName)) {
            $errors[] = 'First name is required.';
        }
        
        if (empty($lastName)) {
            $errors[] = 'Last name is required.';
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if ($programmeId === 0) $errors[] = 'Programme is required.';
        if ($levelId === 0) $errors[] = 'Level is required.';
        if ($classGroupId === 0) $errors[] = 'Class group is required.';
        if (empty($enrollmentDate)) $errors[] = 'Enrollment date is required.';
        
        // Check for duplicate student number
        if (empty($errors) && $studentNumber !== $student['student_number']) {
            $existing = $db->fetchOne("SELECT student_id FROM students WHERE student_number = ? AND student_id != ?", [$studentNumber, $studentId]);
            if ($existing) {
                $errors[] = 'This student number is already in use.';
            }
        }
        
        // Check for duplicate email
        if (empty($errors) && !empty($email) && $email !== $student['email']) {
            $existingEmail = $db->fetchOne("SELECT student_id FROM students WHERE email = ? AND student_id != ?", [$email, $studentId]);
            if ($existingEmail) {
                $errors[] = 'This email is already registered to another student.';
            }
        }
        
        if (empty($errors)) {
            try {
                $fullName = trim($firstName . ' ' . $lastName);
                $studentModel->update($studentId, [
                    'student_number' => $studentNumber,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email ?: null,
                    'phone_number' => $phoneNumber ?: null,
                    'programme_id' => $programmeId,
                    'level_id' => $levelId,
                    'class_group_id' => $classGroupId,
                    'enrollment_date' => $enrollmentDate,
                    'enrollment_status' => $enrollmentStatus
                ]);
                
                Auth::logAction('update', 'students', $studentId, "Updated student: $fullName ($studentNumber)");
                $_SESSION['success'] = "Student '$fullName' has been updated successfully!";
                redirect('/admin/students.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update student. Please try again.';
            }
        }
        
        // Update student array for form display
        $student['student_number'] = $studentNumber;
        $student['first_name'] = $firstName;
        $student['last_name'] = $lastName;
        $student['full_name'] = trim($firstName . ' ' . $lastName);
        $student['email'] = $email;
        $student['phone_number'] = $phoneNumber;
        $student['programme_id'] = $programmeId;
        $student['level_id'] = $levelId;
        $student['class_group_id'] = $classGroupId;
        $student['enrollment_date'] = $enrollmentDate;
        $student['enrollment_status'] = $enrollmentStatus;
    }
}

// Get attendance statistics
$attendanceStats = $db->fetchOne(
    "SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN attendance_status = 'late' THEN 1 ELSE 0 END) as late_count
     FROM attendance_records WHERE student_id = ?",
    [$studentId]
);

$attendanceRate = $attendanceStats['total_records'] > 0 
    ? round(($attendanceStats['present_count'] / $attendanceStats['total_records']) * 100, 1) 
    : 0;

clearFlashData();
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
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb">
                        <a href="/admin/dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/admin/students.php">Students</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Edit</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-user-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Update student information for <?= htmlspecialchars($student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name'])) ?></p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/students/view.php?id=<?= $studentId ?>" class="btn btn-secondary">
                        <i class="fas fa-eye"></i> View Profile
                    </a>
                    <a href="/admin/students.php" class="btn btn-ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <strong>Please fix the following errors:</strong>
                        <ul style="margin: 8px 0 0 16px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-layout">
                <!-- Student Form -->
                <div class="content-card">
                    <div class="card-header">
                        <span><i class="fas fa-user-graduate"></i> Student Information</span>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="editStudentForm" novalidate>
                            <?= csrf_field() ?>
                            
                            <!-- Identification Section -->
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-id-card"></i> Identification
                                </h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="student_number">Student Number</label>
                                        <input type="text" id="student_number" name="student_number" class="form-input" 
                                               value="<?= htmlspecialchars($student['student_number']) ?>" 
                                               style="text-transform: uppercase;" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label required" for="first_name">First Name</label>
                                        <input type="text" id="first_name" name="first_name" class="form-input" 
                                               value="<?= htmlspecialchars($student['first_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="last_name">Last Name</label>
                                        <input type="text" id="last_name" name="last_name" class="form-input" 
                                               value="<?= htmlspecialchars($student['last_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact Section -->
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-address-book"></i> Contact Information
                                </h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="email">Email Address</label>
                                        <input type="email" id="email" name="email" class="form-input" 
                                               value="<?= htmlspecialchars($student['email'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="phone_number">Phone Number</label>
                                        <input type="tel" id="phone_number" name="phone_number" class="form-input" 
                                               value="<?= htmlspecialchars($student['phone_number'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Academic Section -->
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-graduation-cap"></i> Academic Information
                                </h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="programme_id">Programme</label>
                                        <select id="programme_id" name="programme_id" class="form-select" required>
                                            <option value="">Select Programme</option>
                                            <?php foreach ($programmes as $prog): ?>
                                                <option value="<?= $prog['programme_id'] ?>" <?= $student['programme_id'] == $prog['programme_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($prog['programme_code'] . ' - ' . $prog['programme_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label required" for="level_id">Level</label>
                                        <select id="level_id" name="level_id" class="form-select" required>
                                            <option value="">Select Level</option>
                                            <?php foreach ($levels as $level): ?>
                                                <option value="<?= $level['level_id'] ?>" <?= $student['level_id'] == $level['level_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($level['level_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="class_group_id">Class Group</label>
                                        <select id="class_group_id" name="class_group_id" class="form-select" required>
                                            <option value="">Select Class Group</option>
                                            <?php foreach ($classGroups as $group): ?>
                                                <option value="<?= $group['class_group_id'] ?>" <?= $student['class_group_id'] == $group['class_group_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($group['class_group_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label required" for="enrollment_date">Enrollment Date</label>
                                        <input type="date" id="enrollment_date" name="enrollment_date" class="form-input" 
                                               value="<?= htmlspecialchars($student['enrollment_date']) ?>" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="enrollment_status">Enrollment Status</label>
                                    <select id="enrollment_status" name="enrollment_status" class="form-select" required>
                                        <option value="active" <?= $student['enrollment_status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="graduated" <?= $student['enrollment_status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                                        <option value="deferred" <?= $student['enrollment_status'] === 'deferred' ? 'selected' : '' ?>>Deferred</option>
                                        <option value="withdrawn" <?= $student['enrollment_status'] === 'withdrawn' ? 'selected' : '' ?>>Withdrawn</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="/admin/students.php" class="btn btn-ghost btn-lg">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="sidebar-cards">
                    <!-- Student Stats -->
                    <div class="content-card">
                        <div class="card-header">
                            <span><i class="fas fa-chart-pie"></i> Attendance Summary</span>
                        </div>
                        <div class="card-body">
                            <div class="attendance-summary">
                                <div class="attendance-rate">
                                    <div class="rate-value <?= $attendanceRate >= 75 ? 'rate-good' : ($attendanceRate >= 50 ? 'rate-warning' : 'rate-danger') ?>">
                                        <?= $attendanceRate ?>%
                                    </div>
                                    <div class="rate-label">Attendance Rate</div>
                                </div>
                                <div class="attendance-breakdown">
                                    <div class="breakdown-item">
                                        <span class="breakdown-label">Total Records</span>
                                        <span class="breakdown-value"><?= $attendanceStats['total_records'] ?? 0 ?></span>
                                    </div>
                                    <div class="breakdown-item">
                                        <span class="breakdown-label text-success">Present</span>
                                        <span class="breakdown-value"><?= $attendanceStats['present_count'] ?? 0 ?></span>
                                    </div>
                                    <div class="breakdown-item">
                                        <span class="breakdown-label text-danger">Absent</span>
                                        <span class="breakdown-value"><?= $attendanceStats['absent_count'] ?? 0 ?></span>
                                    </div>
                                    <div class="breakdown-item">
                                        <span class="breakdown-label text-warning">Late</span>
                                        <span class="breakdown-value"><?= $attendanceStats['late_count'] ?? 0 ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Danger Zone -->
                    <div class="content-card card-danger">
                        <div class="card-header">
                            <span><i class="fas fa-exclamation-triangle"></i> Danger Zone</span>
                        </div>
                        <div class="card-body">
                            <p class="danger-text">Deleting this student will remove all associated attendance records.</p>
                            <a href="/admin/students/delete.php?id=<?= $studentId ?>" class="btn btn-danger btn-block">
                                <i class="fas fa-trash"></i> Delete Student
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <script>
        document.getElementById('student_number')?.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    </script>

    <style>
        .breadcrumb { display: flex; align-items: center; gap: var(--space-8); font-size: var(--font-size-13); color: var(--color-text-tertiary); margin-bottom: var(--space-8); }
        .breadcrumb a { color: var(--color-text-secondary); text-decoration: none; }
        .breadcrumb a:hover { color: var(--color-primary); }
        .breadcrumb i { font-size: 10px; color: var(--color-text-disabled); }

        .grid-layout { display: grid; grid-template-columns: 1fr 320px; gap: var(--space-24); align-items: start; }
        @media (max-width: 1024px) { .grid-layout { grid-template-columns: 1fr; } }

        .sidebar-cards { display: flex; flex-direction: column; gap: var(--space-20); }

        .attendance-summary { text-align: center; }
        .attendance-rate { margin-bottom: var(--space-20); }
        .rate-value { font-size: 48px; font-weight: 700; font-family: var(--font-secondary); }
        .rate-good { color: var(--color-success); }
        .rate-warning { color: var(--color-warning); }
        .rate-danger { color: var(--color-error); }
        .rate-label { font-size: var(--font-size-13); color: var(--color-text-secondary); }

        .attendance-breakdown { border-top: 1px solid var(--color-border-light); padding-top: var(--space-16); }
        .breakdown-item { display: flex; justify-content: space-between; padding: var(--space-8) 0; }
        .breakdown-label { color: var(--color-text-secondary); }
        .breakdown-value { font-weight: var(--font-weight-semibold); }
        .text-success { color: var(--color-success); }
        .text-danger { color: var(--color-error); }
        .text-warning { color: var(--color-warning); }

        .card-danger { border-color: var(--color-error-light); }
        .card-danger .card-header { background: var(--color-error-light); color: var(--color-error); }
        .danger-text { font-size: var(--font-size-13); color: var(--color-text-secondary); margin-bottom: var(--space-16); }
    </style>
</body>
</html>
