<?php
/**
 * Administrator Dashboard
 * SAKOLA-inspired modern UI design with hero banner and widgets
 */

require_once __DIR__ . '/../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$user = Auth::user();
$db = Database::getInstance();

// ============================================
// CACHED DASHBOARD STATISTICS
// Cache TTL: 5 minutes (300 seconds)
// ============================================

$cacheKey = "admin_dashboard_stats";
$dashboardStats = Cache::remember($cacheKey, function() use ($db) {
    // Basic statistics
    $totalStudents = $db->fetchOne("SELECT COUNT(*) as count FROM students WHERE enrollment_status = 'active'")['count'] ?? 0;
    $totalTutors = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'tutor' AND status = 'active'")['count'] ?? 0;
    $totalProgrammes = $db->fetchOne("SELECT COUNT(*) as count FROM programmes WHERE status = 'active'")['count'] ?? 0;
    $totalCourses = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE status = 'active'")['count'] ?? 0;
    
    // Today's attendance statistics
    $todayDate = date('Y-m-d');
    $todayStats = $db->fetchOne(
        "SELECT 
            COUNT(DISTINCT ar.attendance_id) as total_records,
            SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN ar.attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN ar.attendance_status = 'late' THEN 1 ELSE 0 END) as late_count
         FROM attendance_records ar
         WHERE ar.attendance_date = ?",
        [$todayDate]
    );
    
    $totalRecords = $todayStats['total_records'] ?? 0;
    $presentCount = $todayStats['present_count'] ?? 0;
    $absentCount = $todayStats['absent_count'] ?? 0;
    $lateCount = $todayStats['late_count'] ?? 0;
    $attendanceRate = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0;
    
    // Weekly attendance trends - optimized single query instead of 7 queries
    $weeklyQuery = $db->isPgsql()
        ? "SELECT 
            attendance_date,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE attendance_date >= CURRENT_DATE - INTERVAL '6 days'
           GROUP BY attendance_date
           ORDER BY attendance_date"
        : "SELECT 
            attendance_date,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
           GROUP BY attendance_date
           ORDER BY attendance_date";
    
    $weeklyData = $db->fetchAll($weeklyQuery);
    
    // Build weekly trends array with all 7 days
    $weeklyTrends = [];
    $weeklyMap = [];
    foreach ($weeklyData as $day) {
        $weeklyMap[$day['attendance_date']] = [
            'total' => (int)$day['total'],
            'present' => (int)$day['present']
        ];
    }
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayData = $weeklyMap[$date] ?? ['total' => 0, 'present' => 0];
        $weeklyTrends[] = [
            'date' => date('D, M j', strtotime($date)),
            'total' => $dayData['total'],
            'present' => $dayData['present'],
            'rate' => $dayData['total'] > 0 ? round(($dayData['present'] / $dayData['total']) * 100, 1) : 0
        ];
    }
    
    // Programme distribution
    $programmeStats = $db->fetchAll(
        "SELECT p.programme_name, COUNT(s.student_id) as student_count
         FROM programmes p
         LEFT JOIN students s ON p.programme_id = s.programme_id AND s.enrollment_status = 'active'
         WHERE p.status = 'active'
         GROUP BY p.programme_id
         ORDER BY student_count DESC
         LIMIT 6"
    );
    
    // Monthly attendance comparison - combined query for efficiency
    $currentMonth = date('Y-m');
    $lastMonth = date('Y-m', strtotime('-1 month'));
    
    $monthlyQuery = $db->isPgsql()
        ? "SELECT 
            TO_CHAR(attendance_date, 'YYYY-MM') as month,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE TO_CHAR(attendance_date, 'YYYY-MM') IN (?, ?)
           GROUP BY TO_CHAR(attendance_date, 'YYYY-MM')"
        : "SELECT 
            DATE_FORMAT(attendance_date, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE DATE_FORMAT(attendance_date, '%Y-%m') IN (?, ?)
           GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')";
    
    $monthlyStats = $db->fetchAll($monthlyQuery, [$currentMonth, $lastMonth]);
    
    $currentMonthStats = ['total' => 0, 'present' => 0];
    $lastMonthStats = ['total' => 0, 'present' => 0];
    
    foreach ($monthlyStats as $stat) {
        if ($stat['month'] === $currentMonth) {
            $currentMonthStats = $stat;
        } elseif ($stat['month'] === $lastMonth) {
            $lastMonthStats = $stat;
        }
    }
    
    $currentMonthRate = ($currentMonthStats['total'] ?? 0) > 0 ? round((($currentMonthStats['present'] ?? 0) / $currentMonthStats['total']) * 100, 1) : 0;
    $lastMonthRate = ($lastMonthStats['total'] ?? 0) > 0 ? round((($lastMonthStats['present'] ?? 0) / $lastMonthStats['total']) * 100, 1) : 0;
    
    return [
        'totalStudents' => $totalStudents,
        'totalTutors' => $totalTutors,
        'totalProgrammes' => $totalProgrammes,
        'totalCourses' => $totalCourses,
        'todayStats' => [
            'totalRecords' => $totalRecords,
            'presentCount' => $presentCount,
            'absentCount' => $absentCount,
            'lateCount' => $lateCount,
            'attendanceRate' => $attendanceRate
        ],
        'weeklyTrends' => $weeklyTrends,
        'programmeStats' => $programmeStats,
        'monthlyComparison' => [
            'currentMonthRate' => $currentMonthRate,
            'lastMonthRate' => $lastMonthRate,
            'currentMonthTotal' => (int)($currentMonthStats['total'] ?? 0),
            'lastMonthTotal' => (int)($lastMonthStats['total'] ?? 0)
        ]
    ];
}, 300); // 5 minutes cache

// Extract cached values
$totalStudents = $dashboardStats['totalStudents'];
$totalTutors = $dashboardStats['totalTutors'];
$totalProgrammes = $dashboardStats['totalProgrammes'];
$totalCourses = $dashboardStats['totalCourses'];
$totalRecords = $dashboardStats['todayStats']['totalRecords'];
$presentCount = $dashboardStats['todayStats']['presentCount'];
$absentCount = $dashboardStats['todayStats']['absentCount'];
$lateCount = $dashboardStats['todayStats']['lateCount'];
$attendanceRate = $dashboardStats['todayStats']['attendanceRate'];
$weeklyTrends = $dashboardStats['weeklyTrends'];
$programmeStats = $dashboardStats['programmeStats'];
$currentMonthRate = $dashboardStats['monthlyComparison']['currentMonthRate'];
$lastMonthRate = $dashboardStats['monthlyComparison']['lastMonthRate'];

// Get recent system logs (not cached - shows real-time activity)
$recentLogs = $db->fetchAll(
    "SELECT sl.*, u.full_name FROM system_logs sl 
     LEFT JOIN users u ON sl.user_id = u.user_id 
     ORDER BY sl.created_at DESC LIMIT 8"
);

// Get attendance status distribution for today
$statusDistribution = [
    'present' => $presentCount,
    'absent' => $absentCount,
    'late' => $lateCount
];

// Motivational quotes
$quotes = [
    ["Education is the most powerful weapon which you can use to change the world.", "Nelson Mandela"],
    ["The beautiful thing about learning is that nobody can take it away from you.", "B.B. King"],
    ["Education is not the filling of a pail, but the lighting of a fire.", "W.B. Yeats"],
    ["The only way to do great work is to love what you do.", "Steve Jobs"],
    ["Success is not final, failure is not fatal: it is the courage to continue that counts.", "Winston Churchill"]
];
$randomQuote = $quotes[array_rand($quotes)];

clearFlashData();

$pageTitle = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../app/views/components/admin-sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Top Navigation Area -->
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>

            <!-- Page Header with Welcome Message -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">Welcome back, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?> 👋</h1>
                    <p class="page-subtitle">Here's what's happening with your institution today</p>
                </div>
            </div>

            <!-- Hero Banner with Quote -->
            <div class="hero-banner">
                <span class="hero-label">Quote of the day</span>
                <h2 class="hero-title"><?= htmlspecialchars($randomQuote[0]) ?></h2>
                <p class="hero-author">— <?= htmlspecialchars($randomQuote[1]) ?></p>
                <a href="/admin/reports.php" class="hero-btn">
                    View Reports <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <!-- Statistics Cards -->
            <div class="section-header">
                <h3 class="section-title">Overview</h3>
            </div>
            <div class="grid-4 mb-32">
                <div class="stat-card">
                    <div class="stat-card-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalStudents) ?></div>
                    <div class="stat-card-label">Active Students</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalTutors) ?></div>
                    <div class="stat-card-label">Active Tutors</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalProgrammes) ?></div>
                    <div class="stat-card-label">Programmes</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalCourses) ?></div>
                    <div class="stat-card-label">Active Courses</div>
                </div>
            </div>

            <!-- Today's Attendance Summary -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-calendar-day"></i>
                        Today's Attendance
                    </h2>
                    <span class="badge badge-primary"><?= date('l, F d, Y') ?></span>
                </div>
                <div class="card-body">
                    <?php if ($totalRecords > 0): ?>
                        <div class="grid-4 gap-16">
                            <div class="summary-card">
                                <div class="summary-icon summary-icon-primary">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>
                                <div class="summary-content">
                                    <span class="summary-value"><?= number_format($totalRecords) ?></span>
                                    <span class="summary-label">Total Records</span>
                                </div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-icon summary-icon-success">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="summary-content">
                                    <span class="summary-value"><?= number_format($presentCount) ?></span>
                                    <span class="summary-label">Present</span>
                                </div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-icon summary-icon-danger">
                                    <i class="fas fa-user-times"></i>
                                </div>
                                <div class="summary-content">
                                    <span class="summary-value"><?= number_format($absentCount) ?></span>
                                    <span class="summary-label">Absent</span>
                                </div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-icon summary-icon-warning">
                                    <i class="fas fa-percentage"></i>
                                </div>
                                <div class="summary-content">
                                    <span class="summary-value"><?= $attendanceRate ?>%</span>
                                    <span class="summary-label">Attendance Rate</span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <div class="empty-state-title">No attendance records for today</div>
                            <div class="empty-state-text">Attendance data will appear here once recorded</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Analytics Charts -->
            <div class="grid-2 gap-24 mb-32">
                <!-- Weekly Attendance Trends -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-chart-line"></i>
                            Weekly Attendance Trends
                        </h2>
                        <span class="badge badge-secondary">Last 7 Days</span>
                    </div>
                    <div class="card-body">
                        <canvas id="weeklyTrendsChart" height="250"></canvas>
                    </div>
                </div>

                <!-- Attendance Status Distribution -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-chart-pie"></i>
                            Today's Status Distribution
                        </h2>
                        <span class="badge badge-primary"><?= $totalRecords ?> Records</span>
                    </div>
                    <div class="card-body">
                        <canvas id="statusDistributionChart" height="250"></canvas>
                    </div>
                </div>
            </div>

            <!-- Programme Distribution & Monthly Comparison -->
            <div class="grid-2 gap-24 mb-32">
                <!-- Programme Student Distribution -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-chart-bar"></i>
                            Students by Programme
                        </h2>
                    </div>
                    <div class="card-body">
                        <canvas id="programmeDistributionChart" height="250"></canvas>
                    </div>
                </div>

                <!-- Monthly Comparison -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-calendar-alt"></i>
                            Monthly Attendance Comparison
                        </h2>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyComparisonChart" height="250"></canvas>
                        <div class="comparison-stats">
                            <div class="stat-comparison">
                                <span class="stat-label">This Month</span>
                                <span class="stat-value stat-primary"><?= $currentMonthRate ?>%</span>
                                <span class="stat-detail"><?= number_format($currentMonthStats['total'] ?? 0) ?> records</span>
                            </div>
                            <div class="stat-comparison">
                                <span class="stat-label">Last Month</span>
                                <span class="stat-value stat-secondary"><?= $lastMonthRate ?>%</span>
                                <span class="stat-detail"><?= number_format($lastMonthStats['total'] ?? 0) ?> records</span>
                            </div>
                            <div class="stat-comparison">
                                <span class="stat-label">Change</span>
                                <span class="stat-value <?= ($currentMonthRate - $lastMonthRate) >= 0 ? 'stat-success' : 'stat-danger' ?>">
                                    <?= ($currentMonthRate - $lastMonthRate) >= 0 ? '+' : '' ?><?= number_format($currentMonthRate - $lastMonthRate, 1) ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid-3 gap-16">
                        <a href="/admin/users/create.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-user-plus"></i> Create User
                        </a>
                        <a href="/admin/students/create.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-user-graduate"></i> Add Student
                        </a>
                        <a href="/admin/courses/create.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-book"></i> Create Course
                        </a>
                        <a href="/admin/reports.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-chart-bar"></i> Generate Reports
                        </a>
                        <a href="/admin/programmes/create.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-building"></i> New Programme
                        </a>
                        <a href="/admin/attendance-rules.php" class="btn btn-secondary btn-block">
                            <i class="fas fa-sliders-h"></i> Attendance Rules
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Recent Activity</h2>
                    <div class="table-actions">
                        <a href="/admin/logs.php" class="btn btn-ghost btn-sm">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php if (empty($recentLogs)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-history"></i></div>
                        <div class="table-empty-title">No recent activity</div>
                        <div class="table-empty-text">System activity will appear here</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Description</th>
                                    <th>Date/Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td class="table-cell-name"><?= htmlspecialchars($log['full_name'] ?? 'System') ?></td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?= strtoupper(htmlspecialchars($log['action_type'])) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($log['entity_type']) ?></td>
                                        <td><?= htmlspecialchars($log['action_description']) ?></td>
                                        <td><?= formatDateTime($log['created_at'], 'M d, Y H:i') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- System Information -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        System Information
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid-3">
                        <div class="info-item">
                            <div class="info-label">Institution</div>
                            <div class="info-value"><?= config('app.institution') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Location</div>
                            <div class="info-value"><?= config('app.location') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Current Academic Year</div>
                            <div class="info-value">
                                <?php 
                                $currentYear = $db->fetchOne("SELECT year_name FROM academic_years WHERE is_current = 1");
                                echo htmlspecialchars($currentYear['year_name'] ?? 'Not Set');
                                ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Current Semester</div>
                            <div class="info-value">
                                <?php 
                                $currentSemester = $db->fetchOne("SELECT semester_name FROM semesters WHERE is_current = 1");
                                echo htmlspecialchars($currentSemester['semester_name'] ?? 'Not Set');
                                ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">System Version</div>
                            <div class="info-value">3.0.0 (SAKOLA UI)</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Chart.js default configuration
            Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
            Chart.defaults.color = '#64748B';
            Chart.defaults.borderColor = '#E2E8F0';
            
            // Color palette
            const colors = {
                primary: '#0EA5E9',
                success: '#10B981',
                warning: '#F59E0B',
                danger: '#EF4444',
                secondary: '#6B7280',
                info: '#6366F1'
            };
            
            // 1. Weekly Trends Chart (Line Chart)
            const weeklyTrendsCtx = document.getElementById('weeklyTrendsChart');
            if (weeklyTrendsCtx) {
                new Chart(weeklyTrendsCtx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode(array_column($weeklyTrends, 'date')) ?>,
                        datasets: [{
                            label: 'Attendance Rate (%)',
                            data: <?= json_encode(array_column($weeklyTrends, 'rate')) ?>,
                            borderColor: colors.primary,
                            backgroundColor: 'rgba(14, 165, 233, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: colors.primary,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                padding: 12,
                                titleFont: { size: 14, weight: '600' },
                                bodyFont: { size: 13 },
                                borderColor: 'rgba(226, 232, 240, 0.2)',
                                borderWidth: 1,
                                callbacks: {
                                    label: function(context) {
                                        return 'Attendance: ' + context.parsed.y + '%';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                },
                                grid: {
                                    color: 'rgba(226, 232, 240, 0.5)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
            
            // 2. Status Distribution Chart (Doughnut Chart)
            const statusDistributionCtx = document.getElementById('statusDistributionChart');
            if (statusDistributionCtx) {
                new Chart(statusDistributionCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Present', 'Absent', 'Late'],
                        datasets: [{
                            data: [<?= $presentCount ?>, <?= $absentCount ?>, <?= $lateCount ?>],
                            backgroundColor: [
                                colors.success,
                                colors.danger,
                                colors.warning
                            ],
                            borderWidth: 3,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    font: {
                                        size: 13
                                    },
                                    usePointStyle: true,
                                    pointStyle: 'circle'
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                        return label + ': ' + value + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }
            
            // 3. Programme Distribution Chart (Horizontal Bar Chart)
            const programmeDistributionCtx = document.getElementById('programmeDistributionChart');
            if (programmeDistributionCtx) {
                new Chart(programmeDistributionCtx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_column($programmeStats, 'programme_name')) ?>,
                        datasets: [{
                            label: 'Students',
                            data: <?= json_encode(array_column($programmeStats, 'student_count')) ?>,
                            backgroundColor: colors.primary,
                            borderRadius: 6,
                            barThickness: 30
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                padding: 12
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                },
                                grid: {
                                    color: 'rgba(226, 232, 240, 0.5)'
                                }
                            },
                            y: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
            
            // 4. Monthly Comparison Chart (Bar Chart)
            const monthlyComparisonCtx = document.getElementById('monthlyComparisonChart');
            if (monthlyComparisonCtx) {
                new Chart(monthlyComparisonCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Last Month', 'This Month'],
                        datasets: [{
                            label: 'Attendance Rate (%)',
                            data: [<?= $lastMonthRate ?>, <?= $currentMonthRate ?>],
                            backgroundColor: [colors.secondary, colors.primary],
                            borderRadius: 8,
                            barThickness: 60
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        return 'Attendance: ' + context.parsed.y + '%';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                },
                                grid: {
                                    color: 'rgba(226, 232, 240, 0.5)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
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
            
            // Animate summary cards
            const summaryCards = document.querySelectorAll('.summary-card');
            summaryCards.forEach(function(card, index) {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                
                setTimeout(function() {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100 + 400);
            });
        });
    </script>
    
    <style>
        /* Chart Container Styles */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-24);
        }
        
        .gap-24 {
            gap: var(--space-24);
        }
        
        .mb-32 {
            margin-bottom: var(--space-32);
        }
        
        /* Comparison Stats */
        .comparison-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: var(--space-20);
            margin-top: var(--space-24);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border-light);
        }
        
        .stat-comparison {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: var(--space-16);
            background: var(--color-gray-50);
            border-radius: var(--radius-lg);
        }
        
        .stat-comparison .stat-label {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-8);
        }
        
        .stat-comparison .stat-value {
            font-size: var(--font-size-28);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
        }
        
        .stat-comparison .stat-value.stat-primary {
            color: var(--color-primary);
        }
        
        .stat-comparison .stat-value.stat-secondary {
            color: var(--color-text-secondary);
        }
        
        .stat-comparison .stat-value.stat-success {
            color: var(--color-success);
        }
        
        .stat-comparison .stat-value.stat-danger {
            color: var(--color-error);
        }
        
        .stat-comparison .stat-detail {
            font-size: var(--font-size-12);
            color: var(--color-text-tertiary);
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 640px) {
            .comparison-stats {
                grid-template-columns: 1fr;
                gap: var(--space-12);
            }
        }
        
        /* Chart canvas spacing */
        canvas {
            max-width: 100%;
            height: auto !important;
        }
    </style>
</body>
</html>
