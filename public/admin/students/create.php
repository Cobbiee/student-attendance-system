<?php
/**
 * Create Student
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Add Student';
$db = Database::getInstance();
$errors = [];
$formData = [
    'student_number' => '',
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone_number' => '',
    'programme_id' => '',
    'level_id' => '',
    'class_group_id' => '',
    'enrollment_date' => date('Y-m-d')
];

// Get programmes, levels, and class groups for dropdowns
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");
$classGroups = $db->fetchAll("SELECT * FROM class_groups WHERE status = 'active' ORDER BY class_group_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData['student_number'] = strtoupper(sanitize($_POST['student_number'] ?? ''));
        $formData['first_name'] = sanitize($_POST['first_name'] ?? '');
        $formData['last_name'] = sanitize($_POST['last_name'] ?? '');
        $formData['email'] = sanitize($_POST['email'] ?? '');
        $formData['phone_number'] = sanitize($_POST['phone_number'] ?? '');
        $formData['programme_id'] = (int)($_POST['programme_id'] ?? 0);
        $formData['level_id'] = (int)($_POST['level_id'] ?? 0);
        $formData['class_group_id'] = (int)($_POST['class_group_id'] ?? 0);
        $formData['enrollment_date'] = $_POST['enrollment_date'] ?? '';
        
        // Validation
        if (empty($formData['student_number'])) {
            $errors[] = 'Student number is required.';
        } elseif (!preg_match('/^[A-Z0-9\-\/]+$/', $formData['student_number'])) {
            $errors[] = 'Student number can only contain letters, numbers, hyphens, and slashes.';
        }
        
        if (empty($formData['first_name'])) {
            $errors[] = 'First name is required.';
        }
        
        if (empty($formData['last_name'])) {
            $errors[] = 'Last name is required.';
        }
        
        if (!empty($formData['email']) && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if ($formData['programme_id'] === 0) {
            $errors[] = 'Programme is required.';
        }
        
        if ($formData['level_id'] === 0) {
            $errors[] = 'Level is required.';
        }
        
        if ($formData['class_group_id'] === 0) {
            $errors[] = 'Class group is required.';
        }
        
        if (empty($formData['enrollment_date'])) {
            $errors[] = 'Enrollment date is required.';
        }
        
        // Check if student number exists
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT student_id FROM students WHERE student_number = ?", [$formData['student_number']]);
            if ($existing) {
                $errors[] = 'This student number is already registered.';
            }
        }
        
        // Check if email exists (if provided)
        if (empty($errors) && !empty($formData['email'])) {
            $existingEmail = $db->fetchOne("SELECT student_id FROM students WHERE email = ?", [$formData['email']]);
            if ($existingEmail) {
                $errors[] = 'This email address is already registered to another student.';
            }
        }
        
        if (empty($errors)) {
            try {
                $studentModel = new Student();
                $fullName = trim($formData['first_name'] . ' ' . $formData['last_name']);
                $id = $studentModel->create([
                    'student_number' => $formData['student_number'],
                    'first_name' => $formData['first_name'],
                    'last_name' => $formData['last_name'],
                    'email' => $formData['email'] ?: null,
                    'phone_number' => $formData['phone_number'] ?: null,
                    'programme_id' => $formData['programme_id'],
                    'level_id' => $formData['level_id'],
                    'class_group_id' => $formData['class_group_id'],
                    'enrollment_date' => $formData['enrollment_date'],
                    'enrollment_status' => 'active'
                ]);
                
                Auth::logAction('create', 'students', $id, "Enrolled student: {$fullName} ({$formData['student_number']})");
                $_SESSION['success'] = "Student '{$fullName}' has been enrolled successfully!";
                redirect('/admin/students.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to enroll student. Please try again.';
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
                        <span>Add Student</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-user-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Enroll a new student in the system</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/students/upload.php" class="btn btn-secondary">
                        <i class="fas fa-upload"></i> Bulk Import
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

            <!-- Student Form Card -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-user-graduate"></i> Student Information</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="createStudentForm" novalidate>
                        <?= csrf_field() ?>
                        
                        <!-- Identification Section -->
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-id-card"></i> Identification
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required" for="student_number">Student Number</label>
                                    <input type="text" 
                                           id="student_number" 
                                           name="student_number" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['student_number']) ?>" 
                                           placeholder="e.g., NMC/RGN/2024/001"
                                           style="text-transform: uppercase;"
                                           required
                                           autofocus>
                                    <p class="form-helper">Unique identifier for the student</p>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="first_name">First Name</label>
                                    <input type="text" 
                                           id="first_name" 
                                           name="first_name" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['first_name']) ?>" 
                                           placeholder="Enter first name"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="last_name">Last Name</label>
                                    <input type="text" 
                                           id="last_name" 
                                           name="last_name" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['last_name']) ?>" 
                                           placeholder="Enter last name"
                                           required>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information Section -->
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-address-book"></i> Contact Information
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="email">Email Address</label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['email']) ?>" 
                                           placeholder="student@example.com">
                                    <p class="form-helper">Optional - for notifications</p>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="phone_number">Phone Number</label>
                                    <input type="tel" 
                                           id="phone_number" 
                                           name="phone_number" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['phone_number']) ?>" 
                                           placeholder="+233 XX XXX XXXX">
                                </div>
                            </div>
                        </div>

                        <!-- Academic Information Section -->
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
                                            <option value="<?= $prog['programme_id'] ?>" <?= $formData['programme_id'] == $prog['programme_id'] ? 'selected' : '' ?>>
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
                                            <option value="<?= $level['level_id'] ?>" <?= $formData['level_id'] == $level['level_id'] ? 'selected' : '' ?>>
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
                                            <option value="<?= $group['class_group_id'] ?>" <?= $formData['class_group_id'] == $group['class_group_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($group['class_group_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="enrollment_date">Enrollment Date</label>
                                    <input type="date" 
                                           id="enrollment_date" 
                                           name="enrollment_date" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['enrollment_date']) ?>"
                                           required>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus"></i> Enroll Student
                            </button>
                            <button type="submit" name="save_and_new" value="1" class="btn btn-secondary btn-lg">
                                <i class="fas fa-plus"></i> Save & Add Another
                            </button>
                            <a href="/admin/students.php" class="btn btn-ghost btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <script>
        // Auto-uppercase student number
        document.getElementById('student_number')?.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    </script>

    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            margin-bottom: var(--space-8);
        }
        
        .breadcrumb a {
            color: var(--color-text-secondary);
            text-decoration: none;
            transition: color var(--duration-fast);
        }
        
        .breadcrumb a:hover {
            color: var(--color-primary);
        }
        
        .breadcrumb i {
            font-size: 10px;
            color: var(--color-text-disabled);
        }
    </style>
</body>
</html>
