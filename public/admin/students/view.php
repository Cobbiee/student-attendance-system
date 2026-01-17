<?php
/**
 * View Student Profile
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();
$studentModel = new Student();

$studentId = $_GET['id'] ?? null;

if (!$studentId) {
    $_SESSION['error'] = 'No student ID provided.';
    redirect('/admin/students.php');
}

$student = $studentModel->getWithDetails($studentId);

if (!$student) {
    $_SESSION['error'] = 'Student not found.';
    redirect('/admin/students.php');
}

$pageTitle = 'Student Profile';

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

// Get recent attendance records
$recentAttendance = $db->fetchAll(
    "SELECT ar.*, c.course_code, c.course_name
     FROM attendance_records ar
     JOIN courses c ON ar.course_id = c.course_id
     WHERE ar.student_id = ?
     ORDER BY ar.attendance_date DESC, ar.marked_at DESC
     LIMIT 10",
    [$studentId]
);

// Get courses enrolled via attendance
$enrolledCourses = $db->fetchAll(
    "SELECT DISTINCT c.course_id, c.course_code, c.course_name,
            COUNT(ar.attendance_id) as total_classes,
            SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count
     FROM attendance_records ar
     JOIN courses c ON ar.course_id = c.course_id
     WHERE ar.student_id = ?
     GROUP BY c.course_id
     ORDER BY c.course_code",
    [$studentId]
);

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
                        <span><?= htmlspecialchars($student['student_number']) ?></span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-user-graduate"></i>
                        <?= htmlspecialchars($student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name'])) ?>
                    </h1>
                    <p class="page-subtitle"><?= htmlspecialchars($student['student_number']) ?></p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/students/edit.php?id=<?= $studentId ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit Student
                    </a>
                    <a href="/admin/students.php" class="btn btn-ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <div class="profile-grid">
                <!-- Left Column - Profile Info -->
                <div class="profile-main">
                    <!-- Profile Card -->
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <?= strtoupper(substr($student['full_name'] ?? $student['first_name'] ?? '', 0, 2)) ?>
                            </div>
                            <div class="profile-info">
                                <h2 class="profile-name"><?= htmlspecialchars($student['full_name'] ?? ($student['first_name'] . ' ' . $student['last_name'])) ?></h2>
                                <span class="profile-id"><?= htmlspecialchars($student['student_number']) ?></span>
                                <?php
                                $statusConfig = [
                                    'active' => ['class' => 'status-active', 'icon' => 'fa-check-circle'],
                                    'graduated' => ['class' => 'status-graduated', 'icon' => 'fa-graduation-cap'],
                                    'deferred' => ['class' => 'status-deferred', 'icon' => 'fa-pause-circle'],
                                    'withdrawn' => ['class' => 'status-withdrawn', 'icon' => 'fa-times-circle']
                                ];
                                $config = $statusConfig[$student['enrollment_status']] ?? ['class' => '', 'icon' => 'fa-circle'];
                                ?>
                                <span class="status-badge <?= $config['class'] ?>">
                                    <i class="fas <?= $config['icon'] ?>"></i>
                                    <?= ucfirst($student['enrollment_status']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="profile-details">
                            <div class="detail-row">
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-building"></i> Programme</span>
                                    <span class="detail-value"><?= htmlspecialchars($student['programme_name'] ?? 'N/A') ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-layer-group"></i> Level</span>
                                    <span class="detail-value"><?= htmlspecialchars($student['level_name'] ?? 'N/A') ?></span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-users"></i> Class Group</span>
                                    <span class="detail-value"><?= htmlspecialchars($student['class_group_name'] ?? 'N/A') ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-calendar"></i> Enrolled</span>
                                    <span class="detail-value"><?= formatDateTime($student['enrollment_date'], 'M d, Y') ?></span>
                                </div>
                            </div>
                            <?php if ($student['email'] || $student['phone_number']): ?>
                            <div class="detail-row">
                                <?php if ($student['email']): ?>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-envelope"></i> Email</span>
                                    <span class="detail-value"><a href="mailto:<?= htmlspecialchars($student['email']) ?>"><?= htmlspecialchars($student['email']) ?></a></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($student['phone_number']): ?>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-phone"></i> Phone</span>
                                    <span class="detail-value"><?= htmlspecialchars($student['phone_number']) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Course Performance -->
                    <?php if (!empty($enrolledCourses)): ?>
                    <div class="content-card">
                        <div class="card-header">
                            <span><i class="fas fa-book"></i> Course Attendance</span>
                        </div>
                        <div class="card-body">
                            <div class="course-list">
                                <?php foreach ($enrolledCourses as $course): 
                                    $courseRate = $course['total_classes'] > 0 ? round(($course['present_count'] / $course['total_classes']) * 100, 1) : 0;
                                ?>
                                <div class="course-item">
                                    <div class="course-info">
                                        <span class="course-code"><?= htmlspecialchars($course['course_code']) ?></span>
                                        <span class="course-name"><?= htmlspecialchars($course['course_name']) ?></span>
                                    </div>
                                    <div class="course-progress">
                                        <div class="progress-bar">
                                            <div class="progress-fill <?= $courseRate >= 75 ? 'fill-success' : ($courseRate >= 50 ? 'fill-warning' : 'fill-danger') ?>" style="width: <?= $courseRate ?>%"></div>
                                        </div>
                                        <span class="progress-text"><?= $courseRate ?>%</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Recent Attendance -->
                    <div class="content-card">
                        <div class="card-header">
                            <span><i class="fas fa-history"></i> Recent Attendance</span>
                            <a href="/admin/reports/student-report.php?student_id=<?= $studentId ?>" class="btn btn-ghost btn-sm">
                                View Full Report <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                        <?php if (empty($recentAttendance)): ?>
                        <div class="table-empty">
                            <div class="table-empty-icon"><i class="fas fa-clipboard-list"></i></div>
                            <div class="table-empty-title">No attendance records</div>
                            <div class="table-empty-text">This student has no attendance records yet.</div>
                        </div>
                        <?php else: ?>
                        <div class="data-table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Course</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?= formatDateTime($record['attendance_date'], 'M d, Y') ?></td>
                                        <td>
                                            <span class="course-code"><?= htmlspecialchars($record['course_code']) ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $statusColors = ['present' => 'badge-success', 'absent' => 'badge-error', 'late' => 'badge-warning'];
                                            ?>
                                            <span class="badge <?= $statusColors[$record['attendance_status']] ?? 'badge-info' ?>">
                                                <?= ucfirst($record['attendance_status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column - Stats -->
                <div class="profile-sidebar">
                    <!-- Attendance Stats -->
                    <div class="stats-card">
                        <div class="stats-header">
                            <i class="fas fa-chart-pie"></i>
                            <span>Attendance Summary</span>
                        </div>
                        <div class="stats-body">
                            <div class="attendance-circle <?= $attendanceRate >= 75 ? 'circle-success' : ($attendanceRate >= 50 ? 'circle-warning' : 'circle-danger') ?>">
                                <span class="circle-value"><?= $attendanceRate ?>%</span>
                                <span class="circle-label">Attendance</span>
                            </div>
                            <div class="stats-breakdown">
                                <div class="stat-row">
                                    <span class="stat-label">Total Classes</span>
                                    <span class="stat-value"><?= $attendanceStats['total_records'] ?? 0 ?></span>
                                </div>
                                <div class="stat-row">
                                    <span class="stat-label text-success"><i class="fas fa-check"></i> Present</span>
                                    <span class="stat-value"><?= $attendanceStats['present_count'] ?? 0 ?></span>
                                </div>
                                <div class="stat-row">
                                    <span class="stat-label text-danger"><i class="fas fa-times"></i> Absent</span>
                                    <span class="stat-value"><?= $attendanceStats['absent_count'] ?? 0 ?></span>
                                </div>
                                <div class="stat-row">
                                    <span class="stat-label text-warning"><i class="fas fa-clock"></i> Late</span>
                                    <span class="stat-value"><?= $attendanceStats['late_count'] ?? 0 ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="content-card">
                        <div class="card-header">
                            <span><i class="fas fa-bolt"></i> Quick Actions</span>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions">
                                <a href="/admin/students/edit.php?id=<?= $studentId ?>" class="quick-action-btn">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                                <a href="/admin/reports/student-report.php?student_id=<?= $studentId ?>" class="quick-action-btn">
                                    <i class="fas fa-chart-bar"></i> Full Report
                                </a>
                                <a href="/admin/students/delete.php?id=<?= $studentId ?>" class="quick-action-btn action-danger">
                                    <i class="fas fa-trash"></i> Delete Student
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>

    <style>
        .breadcrumb { display: flex; align-items: center; gap: var(--space-8); font-size: var(--font-size-13); color: var(--color-text-tertiary); margin-bottom: var(--space-8); }
        .breadcrumb a { color: var(--color-text-secondary); text-decoration: none; }
        .breadcrumb a:hover { color: var(--color-primary); }
        .breadcrumb i { font-size: 10px; color: var(--color-text-disabled); }

        .profile-grid { display: grid; grid-template-columns: 1fr 320px; gap: var(--space-24); align-items: start; }
        @media (max-width: 1024px) { .profile-grid { grid-template-columns: 1fr; } }

        .profile-main { display: flex; flex-direction: column; gap: var(--space-24); }
        .profile-sidebar { display: flex; flex-direction: column; gap: var(--space-20); }

        .profile-card { background: white; border-radius: var(--radius-xl); box-shadow: var(--shadow-md); overflow: hidden; }
        .profile-header { display: flex; align-items: center; gap: var(--space-20); padding: var(--space-24); background: linear-gradient(135deg, var(--color-primary), var(--color-primary-dark)); color: white; }
        .profile-avatar { width: 80px; height: 80px; border-radius: var(--radius-full); background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; }
        .profile-name { font-family: var(--font-secondary); font-size: var(--font-size-24); font-weight: 700; margin: 0 0 var(--space-4); }
        .profile-id { font-family: 'SF Mono', monospace; font-size: var(--font-size-14); opacity: 0.9; display: block; margin-bottom: var(--space-8); }

        .status-badge { display: inline-flex; align-items: center; gap: var(--space-6); padding: var(--space-4) var(--space-10); border-radius: var(--radius-full); font-size: var(--font-size-12); font-weight: 500; }
        .status-active { background: rgba(16,185,129,0.2); color: #059669; }
        .status-graduated { background: rgba(14,165,233,0.2); color: #0284c7; }
        .status-deferred { background: rgba(245,158,11,0.2); color: #d97706; }
        .status-withdrawn { background: rgba(239,68,68,0.2); color: #dc2626; }

        .profile-details { padding: var(--space-24); }
        .detail-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: var(--space-16); margin-bottom: var(--space-16); }
        .detail-row:last-child { margin-bottom: 0; }
        .detail-item { }
        .detail-label { display: flex; align-items: center; gap: var(--space-8); font-size: var(--font-size-12); color: var(--color-text-tertiary); margin-bottom: var(--space-4); }
        .detail-value { font-size: var(--font-size-14); font-weight: 500; color: var(--color-text-primary); }
        .detail-value a { color: var(--color-primary); text-decoration: none; }

        .course-list { display: flex; flex-direction: column; gap: var(--space-12); }
        .course-item { display: flex; align-items: center; justify-content: space-between; padding: var(--space-12); background: var(--color-gray-50); border-radius: var(--radius-lg); }
        .course-code { font-weight: 600; color: var(--color-text-primary); }
        .course-name { font-size: var(--font-size-12); color: var(--color-text-secondary); display: block; }
        .course-progress { display: flex; align-items: center; gap: var(--space-12); }
        .progress-bar { width: 100px; height: 6px; background: var(--color-gray-200); border-radius: var(--radius-full); overflow: hidden; }
        .progress-fill { height: 100%; border-radius: var(--radius-full); }
        .fill-success { background: var(--color-success); }
        .fill-warning { background: var(--color-warning); }
        .fill-danger { background: var(--color-error); }
        .progress-text { font-size: var(--font-size-13); font-weight: 600; min-width: 45px; text-align: right; }

        .stats-card { background: white; border-radius: var(--radius-xl); box-shadow: var(--shadow-sm); overflow: hidden; }
        .stats-header { display: flex; align-items: center; gap: var(--space-8); padding: var(--space-16); background: var(--color-gray-50); font-weight: 600; color: var(--color-text-primary); border-bottom: 1px solid var(--color-border-light); }
        .stats-body { padding: var(--space-20); }

        .attendance-circle { width: 120px; height: 120px; border-radius: var(--radius-full); margin: 0 auto var(--space-20); display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .circle-success { background: linear-gradient(135deg, rgba(16,185,129,0.1), rgba(16,185,129,0.2)); border: 4px solid var(--color-success); }
        .circle-warning { background: linear-gradient(135deg, rgba(245,158,11,0.1), rgba(245,158,11,0.2)); border: 4px solid var(--color-warning); }
        .circle-danger { background: linear-gradient(135deg, rgba(239,68,68,0.1), rgba(239,68,68,0.2)); border: 4px solid var(--color-error); }
        .circle-value { font-size: 28px; font-weight: 700; font-family: var(--font-secondary); }
        .circle-label { font-size: var(--font-size-11); color: var(--color-text-secondary); }

        .stats-breakdown { border-top: 1px solid var(--color-border-light); padding-top: var(--space-16); }
        .stat-row { display: flex; justify-content: space-between; padding: var(--space-8) 0; }
        .stat-label { font-size: var(--font-size-13); color: var(--color-text-secondary); display: flex; align-items: center; gap: var(--space-6); }
        .stat-value { font-weight: 600; }
        .text-success { color: var(--color-success); }
        .text-danger { color: var(--color-error); }
        .text-warning { color: var(--color-warning); }

        .quick-actions { display: flex; flex-direction: column; gap: var(--space-8); }
        .quick-action-btn { display: flex; align-items: center; gap: var(--space-10); padding: var(--space-12) var(--space-16); background: var(--color-gray-50); border-radius: var(--radius-lg); color: var(--color-text-primary); text-decoration: none; font-size: var(--font-size-14); font-weight: 500; transition: all var(--duration-fast); }
        .quick-action-btn:hover { background: var(--color-primary-pale); color: var(--color-primary); }
        .quick-action-btn i { width: 16px; }
        .quick-action-btn.action-danger:hover { background: var(--color-error-light); color: var(--color-error); }
    </style>
</body>
</html>
