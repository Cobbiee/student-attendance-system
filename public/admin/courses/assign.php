<?php
require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Assign Course';
$errors = [];
$db = Database::getInstance();

$courseId = $_GET['id'] ?? '';
if (empty($courseId)) {
    $_SESSION['error'] = 'Invalid course ID.';
    header('Location: ../courses.php');
    exit;
}

$course = $db->fetchOne(
    "SELECT c.*, p.programme_name, l.level_name, s.semester_name, ay.year_name
     FROM courses c
     LEFT JOIN programmes p ON c.programme_id = p.programme_id
     LEFT JOIN levels l ON c.level_id = l.level_id
     LEFT JOIN semesters s ON c.semester_id = s.semester_id
     LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
     WHERE c.course_id = ?", [$courseId]
);

if (!$course) {
    $_SESSION['error'] = 'Course not found.';
    header('Location: ../courses.php');
    exit;
}

$existingAssignments = $db->fetchAll(
    "SELECT ca.*, u.full_name as tutor_name, cg.class_group_name
     FROM course_assignments ca
     LEFT JOIN users u ON ca.tutor_id = u.user_id
     LEFT JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
     WHERE ca.course_id = ? ORDER BY u.full_name, cg.class_group_name", [$courseId]
);

$tutors = $db->fetchAll("SELECT user_id, full_name, email FROM users WHERE role = 'tutor' AND status = 'active' ORDER BY full_name");
$classGroups = $db->fetchAll("SELECT * FROM class_groups WHERE programme_id = ? AND level_id = ? ORDER BY class_group_name", 
    [$course['programme_id'], $course['level_id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_assignment'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token.';
    } else {
        $tutorId = $_POST['tutor_id'] ?? '';
        $classGroupId = $_POST['class_group_id'] ?? '';

        if (empty($tutorId)) $errors[] = 'Please select a tutor.';
        if (empty($classGroupId)) $errors[] = 'Please select a class group.';

        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT assignment_id FROM course_assignments WHERE course_id = ? AND tutor_id = ? AND class_group_id = ?",
                [$courseId, $tutorId, $classGroupId]);
            if ($existing) $errors[] = 'This assignment already exists.';
        }

        if (empty($errors)) {
            try {
                $db->execute("INSERT INTO course_assignments (course_id, tutor_id, class_group_id) VALUES (?, ?, ?)",
                    [$courseId, $tutorId, $classGroupId]);
                Auth::logAction('create', 'course_assignments', null, "Assigned course {$course['course_code']}");
                $_SESSION['success'] = 'Course assignment added successfully!';
                header("Location: assign.php?id=$courseId");
                exit;
            } catch (Exception $e) {
                $errors[] = 'Failed to add assignment.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'])) {
        $_SESSION['error'] = 'Invalid security token.';
    } else {
        $assignmentId = $_POST['assignment_id'];
        try {
            $assignment = $db->fetchOne("SELECT tutor_id, class_group_id FROM course_assignments WHERE assignment_id = ?", [$assignmentId]);
            $hasRecords = $db->fetchOne("SELECT COUNT(*) as count FROM attendance_records WHERE course_id = ? AND tutor_id = ? AND class_group_id = ?",
                [$courseId, $assignment['tutor_id'], $assignment['class_group_id']]);

            if ($hasRecords['count'] > 0) {
                $_SESSION['error'] = 'Cannot delete assignment with existing attendance records.';
            } else {
                $db->execute("DELETE FROM course_assignments WHERE assignment_id = ?", [$assignmentId]);
                Auth::logAction('delete', 'course_assignments', $assignmentId, "Deleted course assignment");
                $_SESSION['success'] = 'Assignment deleted successfully!';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'Failed to delete assignment.';
        }
    }
    header("Location: assign.php?id=$courseId");
    exit;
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
                        <i class="fas fa-user-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Assign tutors to <?= htmlspecialchars($course['course_code']) ?> - <?= htmlspecialchars($course['course_name']) ?></p>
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
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($_SESSION['success']) ?></div>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($_SESSION['error']) ?></div>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Course Details
                    </h2>
                </div>
                <div class="card-body">
                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="summary-icon summary-icon-primary">
                                <i class="fas fa-hashtag"></i>
                            </div>
                            <div class="summary-content">
                                <span class="summary-label">Course Code</span>
                                <span class="summary-value"><?= htmlspecialchars($course['course_code']) ?></span>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-icon summary-icon-success">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div class="summary-content">
                                <span class="summary-label">Course Name</span>
                                <span class="summary-value"><?= htmlspecialchars($course['course_name']) ?></span>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-icon summary-icon-info">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="summary-content">
                                <span class="summary-label">Programme</span>
                                <span class="summary-value"><?= htmlspecialchars($course['programme_name']) ?></span>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-icon summary-icon-warning">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div class="summary-content">
                                <span class="summary-label">Level</span>
                                <span class="summary-value"><?= htmlspecialchars($course['level_name']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-plus-circle"></i>
                        Add New Assignment
                    </h2>
                </div>
                <div class="card-body">
                    <?php if (empty($tutors)): ?>
                        <div class="alert alert-info">
                            <span class="alert-icon"><i class="fas fa-info-circle"></i></span>
                            <div class="alert-content">No active tutors available.</div>
                        </div>
                    <?php elseif (empty($classGroups)): ?>
                        <div class="alert alert-info">
                            <span class="alert-icon"><i class="fas fa-info-circle"></i></span>
                            <div class="alert-content">No class groups available for this programme and level.</div>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="assignForm">
                            <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                            <input type="hidden" name="add_assignment" value="1">
                            <div class="filter-grid">
                                <div class="form-group">
                                    <label class="form-label">Tutor *</label>
                                    <select name="tutor_id" class="form-select" required>
                                        <option value="">Select Tutor</option>
                                        <?php foreach ($tutors as $t): ?>
                                            <option value="<?= $t['user_id'] ?>"><?= htmlspecialchars($t['full_name'] . ' (' . $t['email'] . ')') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Class Group *</label>
                                    <select name="class_group_id" class="form-select" required>
                                        <option value="">Select Class Group</option>
                                        <?php foreach ($classGroups as $g): ?>
                                            <option value="<?= $g['class_group_id'] ?>"><?= htmlspecialchars($g['class_group_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="filter-actions">
                                    <button type="submit" class="btn btn-primary" id="assignBtn">
                                        <i class="fas fa-plus"></i>
                                        Add Assignment
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">
                        <i class="fas fa-users"></i>
                        Current Assignments
                        <span class="table-title-badge"><?= count($existingAssignments) ?></span>
                    </h2>
                </div>
                <?php if (empty($existingAssignments)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-user-slash"></i></div>
                        <div class="table-empty-title">No assignments yet</div>
                        <div class="table-empty-text">Start by assigning a tutor to this course</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user"></i> Tutor</th>
                                    <th><i class="fas fa-users"></i> Class Group</th>
                                    <th><i class="fas fa-calendar"></i> Assigned On</th>
                                    <th class="table-cell-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($existingAssignments as $a): ?>
                                    <tr>
                                        <td class="table-cell-name"><?= htmlspecialchars($a['tutor_name']) ?></td>
                                        <td><?= htmlspecialchars($a['class_group_name']) ?></td>
                                        <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                                        <td class="table-cell-actions">
                                            <form method="POST" style="display: inline;" class="deleteForm" onsubmit="return confirm('Remove this assignment?');">
                                                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                                <input type="hidden" name="delete_assignment" value="1">
                                                <input type="hidden" name="assignment_id" value="<?= $a['assignment_id'] ?>">
                                                <button type="submit" class="table-action-btn action-delete" title="Remove">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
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
            
            // Add loading state to assignment form
            const assignForm = document.getElementById('assignForm');
            if (assignForm) {
                assignForm.addEventListener('submit', function() {
                    const btn = document.getElementById('assignBtn');
                    if (btn) {
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning...';
                        btn.disabled = true;
                    }
                });
            }
            
            // Add loading state to delete forms
            const deleteForms = document.querySelectorAll('.deleteForm');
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
</body>
</html>
