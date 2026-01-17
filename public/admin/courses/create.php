<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$pageTitle = 'Create Course';
$errors = [];

$db = Database::getInstance();

// Get programmes, levels, and semesters for dropdowns
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_name");
$semesters = $db->fetchAll(
    "SELECT s.*, ay.year_name 
     FROM semesters s 
     JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id 
     WHERE s.status = 'active' 
     ORDER BY ay.year_name DESC, s.semester_name"
);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Validate inputs
        $courseCode = trim($_POST['course_code'] ?? '');
        $courseName = trim($_POST['course_name'] ?? '');
        $programmeId = $_POST['programme_id'] ?? '';
        $levelId = $_POST['level_id'] ?? '';
        $semesterId = $_POST['semester_id'] ?? '';
        $credits = $_POST['credits'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($courseCode)) $errors[] = 'Course code is required.';
        if (empty($courseName)) $errors[] = 'Course name is required.';
        if (empty($programmeId)) $errors[] = 'Programme is required.';
        if (empty($levelId)) $errors[] = 'Level is required.';
        if (empty($semesterId)) $errors[] = 'Semester is required.';
        if (empty($credits) || !is_numeric($credits) || $credits < 0) $errors[] = 'Valid credits value is required.';

        // Check if course code already exists
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT course_id FROM courses WHERE course_code = ?", [$courseCode]);
            if ($existing) {
                $errors[] = 'Course code already exists. Please use a different code.';
            }
        }

        // If no errors, create the course
        if (empty($errors)) {
            try {
                $courseId = $db->execute(
                    "INSERT INTO courses (course_code, course_name, programme_id, level_id, semester_id, credits, description, status) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$courseCode, $courseName, $programmeId, $levelId, $semesterId, $credits, $description, $status]
                );

                Auth::logAction('create', 'courses', $courseId, "Created course: $courseCode - $courseName");

                $_SESSION['success'] = 'Course created successfully!';
                header('Location: ../courses.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Failed to create course. Please try again.';
                error_log("Error creating course: " . $e->getMessage());
            }
        }
    }
}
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
                        <h1 class="page-title">
                            <i class="fas fa-plus-circle"></i>
                            <?= htmlspecialchars($pageTitle) ?>
                        </h1>
                        <p class="page-subtitle">Add a new course to the system</p>
                    </div>
                    <div class="page-header-actions">
                        <a href="../courses.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Courses
                        </a>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                        <div class="alert-content">
                            <?php foreach ($errors as $error): ?>
                                <p><?= htmlspecialchars($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-book"></i>
                            Course Information
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="createCourseForm">
                            <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="course_code">Course Code <span class="required">*</span></label>
                                    <input type="text" id="course_code" name="course_code" class="form-input" 
                                           value="<?= htmlspecialchars($_POST['course_code'] ?? '') ?>" 
                                           placeholder="e.g., NUR101" required>
                                    <p class="form-helper">Unique identifier for the course</p>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="course_name">Course Name <span class="required">*</span></label>
                                    <input type="text" id="course_name" name="course_name" class="form-input" 
                                           value="<?= htmlspecialchars($_POST['course_name'] ?? '') ?>" 
                                           placeholder="e.g., Introduction to Nursing" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="programme_id">Programme <span class="required">*</span></label>
                                    <select id="programme_id" name="programme_id" class="form-select" required>
                                        <option value="">Select Programme</option>
                                        <?php foreach ($programmes as $programme): ?>
                                            <option value="<?= $programme['programme_id'] ?>" 
                                                <?= (isset($_POST['programme_id']) && $_POST['programme_id'] == $programme['programme_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($programme['programme_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="level_id">Level <span class="required">*</span></label>
                                    <select id="level_id" name="level_id" class="form-select" required>
                                        <option value="">Select Level</option>
                                        <?php foreach ($levels as $level): ?>
                                            <option value="<?= $level['level_id'] ?>" 
                                                <?= (isset($_POST['level_id']) && $_POST['level_id'] == $level['level_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($level['level_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="semester_id">Semester <span class="required">*</span></label>
                                    <select id="semester_id" name="semester_id" class="form-select" required>
                                        <option value="">Select Semester</option>
                                        <?php foreach ($semesters as $semester): ?>
                                            <option value="<?= $semester['semester_id'] ?>" 
                                                <?= (isset($_POST['semester_id']) && $_POST['semester_id'] == $semester['semester_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($semester['year_name'] . ' - ' . $semester['semester_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="credits">Credits <span class="required">*</span></label>
                                    <input type="number" id="credits" name="credits" class="form-input" 
                                           value="<?= htmlspecialchars($_POST['credits'] ?? '') ?>" 
                                           min="0" step="0.5" placeholder="e.g., 3" required>
                                    <p class="form-helper">Credit hours for this course</p>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="description">Description</label>
                                <textarea id="description" name="description" class="form-input form-textarea" rows="4" 
                                          placeholder="Brief description of the course content and objectives"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="status">Status <span class="required">*</span></label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= (!isset($_POST['status']) || $_POST['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= (isset($_POST['status']) && $_POST['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-save"></i>
                                    Create Course
                                </button>
                                <a href="../courses.php" class="btn btn-ghost">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        // Auto-dismiss alerts after 4 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }, 4000);
            });
            
            // Add loading state to form submission
            const form = document.getElementById('createCourseForm');
            if (form) {
                form.addEventListener('submit', function() {
                    const btn = document.getElementById('submitBtn');
                    if (btn) {
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
                        btn.disabled = true;
                    }
                });
            }
            
            // Real-time validation feedback
            const inputs = document.querySelectorAll('.form-input, .form-select');
            inputs.forEach(function(input) {
                input.addEventListener('blur', function() {
                    if (input.hasAttribute('required') && !input.value.trim()) {
                        input.classList.add('error');
                    } else {
                        input.classList.remove('error');
                    }
                });
                
                input.addEventListener('input', function() {
                    if (input.classList.contains('error') && input.value.trim()) {
                        input.classList.remove('error');
                    }
                });
            });
            
            // Credits validation
            const creditsInput = document.getElementById('credits');
            if (creditsInput) {
                creditsInput.addEventListener('input', function() {
                    const value = parseFloat(this.value);
                    if (isNaN(value) || value < 0) {
                        this.classList.add('error');
                    } else {
                        this.classList.remove('error');
                    }
                });
            }
        });
    </script>
</body>
</html>
