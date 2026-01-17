<?php
/**
 * Create Semester
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Add Semester';
$db = Database::getInstance();
$errors = [];
$formData = [
    'academic_year_id' => '',
    'semester_code' => '',
    'semester_name' => '',
    'start_date' => '',
    'end_date' => '',
    'is_current' => false,
    'status' => 'active'
];

// Get academic years for dropdown
$academicYears = $db->fetchAll("SELECT * FROM academic_years WHERE status = 'active' ORDER BY start_date DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData['academic_year_id'] = (int)($_POST['academic_year_id'] ?? 0);
        $formData['semester_code'] = sanitize($_POST['semester_code'] ?? '');
        $formData['semester_name'] = sanitize($_POST['semester_name'] ?? '');
        $formData['start_date'] = $_POST['start_date'] ?? '';
        $formData['end_date'] = $_POST['end_date'] ?? '';
        $formData['is_current'] = isset($_POST['is_current']);
        $formData['status'] = $_POST['status'] ?? 'active';
        
        // Validation
        if ($formData['academic_year_id'] === 0) {
            $errors[] = 'Academic year is required.';
        }
        
        if (empty($formData['semester_code'])) {
            $errors[] = 'Semester code is required.';
        }
        
        if (empty($formData['semester_name'])) {
            $errors[] = 'Semester name is required.';
        }
        
        if (empty($formData['start_date'])) {
            $errors[] = 'Start date is required.';
        }
        
        if (empty($formData['end_date'])) {
            $errors[] = 'End date is required.';
        }
        
        if ($formData['start_date'] && $formData['end_date'] && $formData['start_date'] >= $formData['end_date']) {
            $errors[] = 'End date must be after start date.';
        }
        
        // Check if semester code exists
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT semester_id FROM semesters WHERE semester_code = ?", [$formData['semester_code']]);
            if ($existing) {
                $errors[] = 'This semester code already exists.';
            }
        }
        
        // If setting as current, unset other current semesters
        if (empty($errors) && $formData['is_current']) {
            $db->execute("UPDATE semesters SET is_current = FALSE WHERE is_current = TRUE");
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "INSERT INTO semesters (academic_year_id, semester_code, semester_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$formData['academic_year_id'], $formData['semester_code'], $formData['semester_name'], $formData['start_date'], $formData['end_date'], $formData['is_current'], $formData['status']]
                );
                
                Auth::logAction('create', 'semesters', $db->getConnection()->lastInsertId(), "Created semester: {$formData['semester_name']}");
                $_SESSION['success'] = "Semester '{$formData['semester_name']}' has been created successfully!";
                redirect('/admin/semesters.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create semester. Please try again.';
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
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb">
                        <a href="/admin/dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/admin/semesters.php">Semesters</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Add</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Create a new semester</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/semesters.php" class="btn btn-secondary">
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

            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-calendar-week"></i> Semester Information</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="" novalidate>
                        <?= csrf_field() ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="academic_year_id">Academic Year</label>
                                <select id="academic_year_id" name="academic_year_id" class="form-select" required>
                                    <option value="">-- Select Academic Year --</option>
                                    <?php foreach ($academicYears as $year): ?>
                                        <option value="<?= $year['academic_year_id'] ?>" <?= $formData['academic_year_id'] == $year['academic_year_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($year['year_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="semester_code">Semester Code</label>
                                <input type="text" 
                                       id="semester_code" 
                                       name="semester_code" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($formData['semester_code']) ?>" 
                                       placeholder="e.g., SEM1-2024"
                                       required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label required" for="semester_name">Semester Name</label>
                            <input type="text" 
                                   id="semester_name" 
                                   name="semester_name" 
                                   class="form-input" 
                                   value="<?= htmlspecialchars($formData['semester_name']) ?>" 
                                   placeholder="e.g., First Semester 2024/2025"
                                   required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="start_date">Start Date</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($formData['start_date']) ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($formData['end_date']) ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="completed" <?= $formData['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="archived" <?= $formData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Set as Current Semester</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $formData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Mark this as the current semester</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Create Semester
                            </button>
                            <a href="/admin/semesters.php" class="btn btn-ghost btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
