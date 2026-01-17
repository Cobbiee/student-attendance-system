<?php
/**
 * My Courses - Tutor Portal
 * SAKOLA-inspired modern UI design
 * View assigned courses and course details
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'My Courses';
$db = Database::getInstance();
$tutorId = Auth::id();

// Get filter parameters
$semesterId = $_GET['semester_id'] ?? '';
$levelId = $_GET['level_id'] ?? '';
$status = $_GET['status'] ?? '';

// Build query with filters
$query = "SELECT ca.*, c.course_name, c.course_code, c.credits, c.status as course_status,
          cg.class_group_name, s.semester_name, ay.year_name, l.level_name, p.programme_name,
          (SELECT COUNT(*) FROM students st WHERE st.class_group_id = ca.class_group_id AND st.enrollment_status = 'active') as student_count
          FROM course_assignments ca
          JOIN courses c ON ca.course_id = c.course_id
          JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
          JOIN semesters s ON c.semester_id = s.semester_id
          JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
          JOIN levels l ON c.level_id = l.level_id
          JOIN programmes p ON c.programme_id = p.programme_id
          WHERE ca.tutor_id = ?";

$params = [$tutorId];

if ($semesterId) {
    $query .= " AND c.semester_id = ?";
    $params[] = $semesterId;
}

if ($levelId) {
    $query .= " AND c.level_id = ?";
    $params[] = $levelId;
}

if ($status) {
    $query .= " AND ca.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY ay.year_name DESC, s.semester_name, c.course_name";

$assignedCourses = $db->fetchAll($query, $params);

// Get filter options
$semesters = $db->fetchAll(
    "SELECT DISTINCT s.semester_id, s.semester_name, ay.year_name 
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN semesters s ON c.semester_id = s.semester_id
     JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
     WHERE ca.tutor_id = ?
     ORDER BY ay.year_name DESC, s.semester_name",
    [$tutorId]
);

$levels = $db->fetchAll(
    "SELECT DISTINCT l.level_id, l.level_name
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN levels l ON c.level_id = l.level_id
     WHERE ca.tutor_id = ?
     ORDER BY l.level_name",
    [$tutorId]
);

// Calculate overall statistics (not filtered)
$statsQuery = "SELECT ca.status,
               (SELECT COUNT(*) FROM students st WHERE st.class_group_id = ca.class_group_id AND st.enrollment_status = 'active') as student_count
               FROM course_assignments ca
               WHERE ca.tutor_id = ?";
$allCourses = $db->fetchAll($statsQuery, [$tutorId]);
$totalCourses = count($allCourses);
$activeCourses = count(array_filter($allCourses, fn($c) => $c['status'] === 'active'));
$totalStudents = array_sum(array_column($allCourses, 'student_count'));

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../app/views/components/tutor-sidebar.php'; ?>
        <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
        
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-book"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">View and manage your assigned courses</p>
                </div>
                <div class="page-header-actions">
                    <a href="/tutor/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success" id="successAlert">
                    <?= htmlspecialchars($_SESSION['success']) ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="section-header">
                <h3 class="section-title">Overview</h3>
            </div>
            <div class="grid-3 mb-32">
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-primary">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalCourses) ?></div>
                    <div class="stat-card-label">Total Courses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($activeCourses) ?></div>
                    <div class="stat-card-label">Active Courses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalStudents) ?></div>
                    <div class="stat-card-label">Total Students</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-filter"></i>
                        Filter Courses
                    </h2>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="window.location.href='courses.php';">
                        <i class="fas fa-times"></i> Clear All
                    </button>
                </div>
                <div class="card-body">
                    <form method="GET" id="filterForm">
                        <div class="grid-4 gap-16">
                            <div class="form-group">
                                <label class="form-label" for="semester_id">
                                    <i class="fas fa-calendar"></i> Semester
                                </label>
                                <select name="semester_id" id="semester_id" class="form-select">
                                    <option value="">All Semesters</option>
                                    <?php foreach ($semesters as $sem): ?>
                                        <option value="<?= $sem['semester_id'] ?>" <?= $semesterId == $sem['semester_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sem['year_name'] . ' - ' . $sem['semester_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="level_id">
                                    <i class="fas fa-layer-group"></i> Level
                                </label>
                                <select name="level_id" id="level_id" class="form-select">
                                    <option value="">All Levels</option>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['level_id'] ?>" <?= $levelId == $level['level_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($level['level_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="status">
                                    <i class="fas fa-toggle-on"></i> Status
                                </label>
                                <select name="status" id="status" class="form-select">
                                    <option value="">All Statuses</option>
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block" id="applyBtn">
                                    <i class="fas fa-filter"></i> Apply
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Courses Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">
                        <i class="fas fa-list"></i>
                        My Assigned Courses
                    </h2>
                    <span class="badge badge-info"><?= count($assignedCourses) ?> courses</span>
                </div>

                <?php if (empty($assignedCourses)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-book-open"></i></div>
                        <div class="table-empty-title">No Courses Found</div>
                        <div class="table-empty-text">You have no assigned courses matching the selected filters.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Programme</th>
                                    <th>Level</th>
                                    <th>Class Group</th>
                                    <th>Semester</th>
                                    <th>Students</th>
                                    <th>Credits</th>
                                    <th>Status</th>
                                    <th class="table-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignedCourses as $course): ?>
                                    <tr>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($course['course_code']) ?></span></td>
                                        <td class="table-cell-name"><?= htmlspecialchars($course['course_name']) ?></td>
                                        <td><?= htmlspecialchars($course['programme_name']) ?></td>
                                        <td><?= htmlspecialchars($course['level_name']) ?></td>
                                        <td><?= htmlspecialchars($course['class_group_name']) ?></td>
                                        <td><?= htmlspecialchars($course['semester_name']) ?></td>
                                        <td><span class="badge badge-info"><?= $course['student_count'] ?></span></td>
                                        <td><?= htmlspecialchars($course['credits']) ?></td>
                                        <td>
                                            <?php
                                            $statusClass = [
                                                'active' => 'badge-success',
                                                'inactive' => 'badge-secondary',
                                                'completed' => 'badge-info'
                                            ];
                                            $class = $statusClass[$course['status']] ?? 'badge-secondary';
                                            ?>
                                            <span class="badge <?= $class ?>">
                                                <?= ucfirst(htmlspecialchars($course['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="table-actions">
                                            <a href="/tutor/attendance/mark.php?course_id=<?= $course['course_id'] ?>&class_group_id=<?= $course['class_group_id'] ?>" 
                                               class="btn btn-primary btn-sm" title="Mark Attendance">
                                                <i class="fas fa-check"></i> Mark
                                            </a>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss success alert
            const successAlert = document.getElementById('successAlert');
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 300);
                }, 4000);
            }
            
            // Apply filters button loading state
            const applyBtn = document.getElementById('applyBtn');
            const filterForm = document.getElementById('filterForm');
            if (filterForm && applyBtn) {
                filterForm.addEventListener('submit', function() {
                    applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
                    applyBtn.disabled = true;
                });
            }
            
            // Animate stat cards on load
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(function(card, index) {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                
                setTimeout(function() {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
    
    <style>
        /* Responsive Grid */
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            align-items: end;
        }
        
        @media (max-width: 1024px) {
            .grid-3 {
                grid-template-columns: repeat(2, 1fr);
            }
            .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .grid-3 {
                grid-template-columns: 1fr;
            }
            .grid-4 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
