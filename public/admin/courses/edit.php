<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Edit Course';
$errors = [];
$db = Database::getInstance();

$courseId = $_GET['id'] ?? '';
if (empty($courseId)) {
    $_SESSION['error'] = 'Invalid course ID.';
    header('Location: ../courses.php');
    exit;
}

$course = $db->fetchOne("SELECT * FROM courses WHERE course_id = ?", [$courseId]);
if (!$course) {
    $_SESSION['error'] = 'Course not found.';
    header('Location: ../courses.php');
    exit;
}

$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_name");
$semesters = $db->fetchAll(
    "SELECT s.*, ay.year_name FROM semesters s 
     JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id 
     WHERE s.status = 'active' ORDER BY ay.year_name DESC, s.semester_name"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token.';
    } else {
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
        if (empty($credits) || !is_numeric($credits) || $credits < 0) $errors[] = 'Valid credits required.';

        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT course_id FROM courses WHERE course_code = ? AND course_id != ?", [$courseCode, $courseId]);
            if ($existing) $errors[] = 'Course code already exists.';
        }

        if (empty($errors)) {
            try {
                $db->execute(
                    "UPDATE courses SET course_code = ?, course_name = ?, programme_id = ?, level_id = ?, 
                     semester_id = ?, credits = ?, description = ?, status = ? WHERE course_id = ?",
                    [$courseCode, $courseName, $programmeId, $levelId, $semesterId, $credits, $description, $status, $courseId]
                );
                Auth::logAction('update', 'courses', $courseId, "Updated course: $courseCode - $courseName");
                $_SESSION['success'] = 'Course updated successfully!';
                header('Location: ../courses.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Failed to update course.';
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
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Update course information</p>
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
                        <?php foreach ($errors as $e): ?>
                            <p><?= htmlspecialchars($e) ?></p>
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
                    <form method="POST" id="editCourseForm">
                            <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Course Code *</label>
                                    <input type="text" name="course_code" class="form-input" value="<?= htmlspecialchars($_POST['course_code'] ?? $course['course_code']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Course Name *</label>
                                    <input type="text" name="course_name" class="form-input" value="<?= htmlspecialchars($_POST['course_name'] ?? $course['course_name']) ?>" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Programme *</label>
                                    <select name="programme_id" class="form-select" required>
                                        <option value="">Select Programme</option>
                                        <?php foreach ($programmes as $p): ?>
                                            <option value="<?= $p['programme_id'] ?>" <?= ($_POST['programme_id'] ?? $course['programme_id']) == $p['programme_id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['programme_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Level *</label>
                                    <select name="level_id" class="form-select" required>
                                        <option value="">Select Level</option>
                                        <?php foreach ($levels as $l): ?>
                                            <option value="<?= $l['level_id'] ?>" <?= ($_POST['level_id'] ?? $course['level_id']) == $l['level_id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['level_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Semester *</label>
                                    <select name="semester_id" class="form-select" required>
                                        <option value="">Select Semester</option>
                                        <?php foreach ($semesters as $s): ?>
                                            <option value="<?= $s['semester_id'] ?>" <?= ($_POST['semester_id'] ?? $course['semester_id']) == $s['semester_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['year_name'] . ' - ' . $s['semester_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Credits *</label>
                                    <input type="number" name="credits" class="form-input" value="<?= htmlspecialchars($_POST['credits'] ?? $course['credits']) ?>" required min="0" step="0.5">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-input form-textarea" rows="4"><?= htmlspecialchars($_POST['description'] ?? $course['description'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status *</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?= ($_POST['status'] ?? $course['status']) === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= ($_POST['status'] ?? $course['status']) === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-save"></i>
                                    Update Course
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
            const form = document.getElementById('editCourseForm');
            if (form) {
                form.addEventListener('submit', function() {
                    const btn = document.getElementById('submitBtn');
                    if (btn) {
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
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
        });
    </script>
</body>
</html>
