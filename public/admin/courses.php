<?php
/**
 * Course Management
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

// Get filter parameters
$programmeId = $_GET['programme_id'] ?? '';
$levelId = $_GET['level_id'] ?? '';
$semesterId = $_GET['semester_id'] ?? '';

// Build query with filters
$query = "SELECT c.*, p.programme_name, l.level_name, s.semester_name, ay.year_name
          FROM courses c
          LEFT JOIN programmes p ON c.programme_id = p.programme_id
          LEFT JOIN levels l ON c.level_id = l.level_id
          LEFT JOIN semesters s ON c.semester_id = s.semester_id
          LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
          WHERE 1=1";

$params = [];

if ($programmeId) {
    $query .= " AND c.programme_id = ?";
    $params[] = $programmeId;
}

if ($levelId) {
    $query .= " AND c.level_id = ?";
    $params[] = $levelId;
}

if ($semesterId) {
    $query .= " AND c.semester_id = ?";
    $params[] = $semesterId;
}

$query .= " ORDER BY p.programme_name, l.level_name, c.course_name";

$db = Database::getInstance();
$courses = $db->fetchAll($query, $params);

// Get filter options
$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_name");
$semesters = $db->fetchAll(
    "SELECT s.*, ay.year_name 
     FROM semesters s 
     JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id 
     WHERE s.status = 'active' 
     ORDER BY ay.year_name DESC, s.semester_name"
);

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'])) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        header('Location: courses.php');
        exit;
    }
    
    $courseId = $_POST['course_id'];
    
    try {
        $hasRecords = $db->fetchOne(
            "SELECT COUNT(*) as count FROM attendance_records WHERE course_id = ?",
            [$courseId]
        );
        
        if ($hasRecords['count'] > 0) {
            $_SESSION['error'] = 'Cannot delete course with existing attendance records. Please archive it instead.';
        } else {
            $db->execute("DELETE FROM course_assignments WHERE course_id = ?", [$courseId]);
            $db->execute("DELETE FROM courses WHERE course_id = ?", [$courseId]);
            
            Auth::logAction('delete', 'courses', $courseId, 'Deleted course');
            $_SESSION['success'] = 'Course deleted successfully!';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete course. Please try again.';
        error_log("Error deleting course: " . $e->getMessage());
    }
    
    header('Location: courses.php');
    exit;
}

$successMessage = $_SESSION['success'] ?? null;
$errorMessage = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<?php $pageTitle = 'Course Management'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../app/views/components/admin-sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Top Navigation Area -->
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
            
            <!-- Page Header -->
            <div class="page-header d-flex justify-between align-center">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-book-open"></i>
                        Course Management
                        <span class="page-title-badge"><?= count($courses) ?></span>
                    </h1>
                    <p class="page-subtitle">Manage courses and tutor assignments</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/courses/create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Course
                    </a>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($successMessage) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($errorMessage) ?></div>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-filter"></i> Filter Courses</span>
                </div>
                <div class="card-body">
                    <form method="GET" action="courses.php">
                        <div class="grid-4">
                            <div class="form-group">
                                <label for="programme_id" class="form-label">Programme</label>
                                <select id="programme_id" name="programme_id" class="form-select">
                                    <option value="">All Programmes</option>
                                    <?php foreach ($programmes as $programme): ?>
                                        <option value="<?= $programme['programme_id'] ?>" <?= $programmeId == $programme['programme_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($programme['programme_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="level_id" class="form-label">Level</label>
                                <select id="level_id" name="level_id" class="form-select">
                                    <option value="">All Levels</option>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['level_id'] ?>" <?= $levelId == $level['level_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($level['level_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="semester_id" class="form-label">Semester</label>
                                <select id="semester_id" name="semester_id" class="form-select">
                                    <option value="">All Semesters</option>
                                    <?php foreach ($semesters as $semester): ?>
                                        <option value="<?= $semester['semester_id'] ?>" <?= $semesterId == $semester['semester_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($semester['year_name'] . ' - ' . $semester['semester_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group d-flex align-end gap-8">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Apply
                                </button>
                                <a href="courses.php" class="btn btn-secondary">Clear</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Courses Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Courses</h2>
                </div>

                <?php if (empty($courses)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-book-open"></i></div>
                        <div class="table-empty-title">No courses found</div>
                        <div class="table-empty-text">Try adjusting your filters or add a new course</div>
                        <a href="/admin/courses/create.php" class="btn btn-primary mt-16">
                            <i class="fas fa-plus"></i> Add Course
                        </a>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="sortable">Code</th>
                                    <th class="sortable">Course Name</th>
                                    <th>Programme</th>
                                    <th>Level</th>
                                    <th>Semester</th>
                                    <th>Credits</th>
                                    <th>Status</th>
                                    <th class="table-cell-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td class="table-cell-id"><?= htmlspecialchars($course['course_code']) ?></td>
                                        <td class="table-cell-name"><?= htmlspecialchars($course['course_name']) ?></td>
                                        <td><?= htmlspecialchars($course['programme_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($course['level_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($course['semester_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($course['credits']) ?></td>
                                        <td>
                                            <span class="badge <?= $course['status'] === 'active' ? 'badge-success' : 'badge-cancelled' ?>">
                                                <?= strtoupper($course['status']) ?>
                                            </span>
                                        </td>
                                        <td class="table-cell-actions">
                                            <div class="table-row-actions">
                                                <a href="/admin/courses/edit.php?id=<?= $course['course_id'] ?>" class="table-action-btn" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="/admin/courses/assign.php?id=<?= $course['course_id'] ?>" class="table-action-btn" title="Assign Tutor">
                                                    <i class="fas fa-user-plus"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this course?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                                    <input type="hidden" name="course_id" value="<?= $course['course_id'] ?>">
                                                    <button type="submit" name="delete_course" class="table-action-btn action-delete" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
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
            
            // Add loading state to filter form
            const filterForm = document.querySelector('form[action="courses.php"]');
            if (filterForm) {
                filterForm.addEventListener('submit', function(e) {
                    const submitBtn = filterForm.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
                        submitBtn.disabled = true;
                    }
                });
            }
            
            // Add loading state to delete forms
            const deleteForms = document.querySelectorAll('form[onsubmit*="delete"]');
            deleteForms.forEach(function(form) {
                form.addEventListener('submit', function() {
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                        btn.disabled = true;
                    }
                });
            });
        });
    </script>
    
    <style>
        .align-end { align-items: flex-end; }
        .gap-8 { gap: var(--space-8); }
        .mt-16 { margin-top: var(--space-16); }
    </style>
</body>
</html>
