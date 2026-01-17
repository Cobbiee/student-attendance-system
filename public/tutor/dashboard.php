<?php
/**
 * Tutor Dashboard
 * SAKOLA-inspired modern UI design with hero banner and widgets
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Dashboard';
$user = Auth::user();
$db = Database::getInstance();
$tutorId = Auth::id();

// Get assigned courses count
$assignedCourses = $db->fetchAll(
    "SELECT ca.*, c.course_name, c.course_code, cg.class_group_name, s.semester_name
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
     JOIN semesters s ON c.semester_id = s.semester_id
     WHERE ca.tutor_id = ? AND ca.status = 'active'
     ORDER BY c.course_name",
    [$tutorId]
);

$totalAssignments = count($assignedCourses);

// ============================================
// CACHED DASHBOARD STATISTICS
// Cache TTL: 5 minutes (300 seconds)
// ============================================

$cacheKey = "tutor_{$tutorId}_dashboard_stats";
$dashboardStats = Cache::remember($cacheKey, function() use ($db, $tutorId, $assignedCourses) {
    $today = date('Y-m-d');
    
    // Calculate pending attendance (courses with no attendance marked today)
    // Optimized: Single query using NOT EXISTS instead of loop
    $pendingCount = $db->fetchOne(
        "SELECT COUNT(*) as count
         FROM course_assignments ca
         WHERE ca.tutor_id = ? 
         AND ca.status = 'active'
         AND NOT EXISTS (
            SELECT 1 FROM attendance_records ar 
            WHERE ar.course_id = ca.course_id 
            AND ar.class_group_id = ca.class_group_id 
            AND ar.attendance_date = ?
            AND ar.is_draft = FALSE
         )",
        [$tutorId, $today]
    )['count'];
    
    // Count draft attendance records needing completion
    $draftResult = $db->fetchOne(
        "SELECT COUNT(DISTINCT CONCAT(course_id, '-', class_group_id, '-', attendance_date)) as count 
         FROM attendance_records 
         WHERE tutor_id = ? AND is_draft = TRUE",
        [$tutorId]
    );
    $draftCount = $draftResult['count'] ?? 0;
    
    // 1. Weekly Marking Activity - optimized single query instead of 7 queries
    $weeklyQuery = $db->isPgsql() 
        ? "SELECT 
            DATE(marked_at) as mark_date,
            COUNT(*) as records_marked
           FROM attendance_records 
           WHERE tutor_id = ? AND DATE(marked_at) >= CURRENT_DATE - INTERVAL '6 days'
           GROUP BY DATE(marked_at)
           ORDER BY mark_date"
        : "SELECT 
            DATE(marked_at) as mark_date,
            COUNT(*) as records_marked
           FROM attendance_records 
           WHERE tutor_id = ? AND DATE(marked_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
           GROUP BY DATE(marked_at)
           ORDER BY mark_date";
    
    $weeklyData = $db->fetchAll($weeklyQuery, [$tutorId]);
    
    // Build weekly activity array with all 7 days
    $weeklyActivity = [];
    $weeklyMap = [];
    foreach ($weeklyData as $day) {
        $weeklyMap[$day['mark_date']] = (int)$day['records_marked'];
    }
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $weeklyActivity[] = [
            'date' => date('D, M j', strtotime($date)),
            'count' => $weeklyMap[$date] ?? 0
        ];
    }
    
    // 2. Attendance Status Distribution
    $statusStats = $db->fetchAll(
        "SELECT 
            attendance_status,
            COUNT(*) as count
         FROM attendance_records
         WHERE tutor_id = ?
         GROUP BY attendance_status",
        [$tutorId]
    );
    
    $statusDistribution = [
        'present' => 0,
        'absent' => 0,
        'late' => 0
    ];
    foreach ($statusStats as $stat) {
        $statusDistribution[$stat['attendance_status']] = (int)$stat['count'];
    }
    
    // 3. Course Performance - attendance rate by assigned course
    $coursePerformance = $db->fetchAll(
        "SELECT 
            c.course_code,
            c.course_name,
            COUNT(*) as total_records,
            SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count
         FROM course_assignments ca
         JOIN courses c ON ca.course_id = c.course_id
         LEFT JOIN attendance_records ar ON ar.course_id = c.course_id AND ar.tutor_id = ca.tutor_id
         WHERE ca.tutor_id = ? AND ca.status = 'active'
         GROUP BY c.course_id, c.course_code, c.course_name
         ORDER BY c.course_code
         LIMIT 10",
        [$tutorId]
    );
    
    foreach ($coursePerformance as &$course) {
        $total = (int)($course['total_records'] ?? 0);
        $present = (int)($course['present_count'] ?? 0);
        $course['rate'] = $total > 0 ? round(($present / $total) * 100, 1) : 0;
    }
    
    // 4. Monthly Comparison - combined query for efficiency
    $currentMonth = date('Y-m');
    $lastMonth = date('Y-m', strtotime('-1 month'));
    
    $monthlyQuery = $db->isPgsql()
        ? "SELECT 
            TO_CHAR(attendance_date, 'YYYY-MM') as month,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE tutor_id = ? AND TO_CHAR(attendance_date, 'YYYY-MM') IN (?, ?)
           GROUP BY TO_CHAR(attendance_date, 'YYYY-MM')"
        : "SELECT 
            DATE_FORMAT(attendance_date, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present
           FROM attendance_records 
           WHERE tutor_id = ? AND DATE_FORMAT(attendance_date, '%Y-%m') IN (?, ?)
           GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')";
    
    $monthlyStats = $db->fetchAll($monthlyQuery, [$tutorId, $currentMonth, $lastMonth]);
    
    $currentMonthStats = ['total' => 0, 'present' => 0];
    $lastMonthStats = ['total' => 0, 'present' => 0];
    
    foreach ($monthlyStats as $stat) {
        if ($stat['month'] === $currentMonth) {
            $currentMonthStats = $stat;
        } elseif ($stat['month'] === $lastMonth) {
            $lastMonthStats = $stat;
        }
    }
    
    $currentMonthRate = ($currentMonthStats['total'] ?? 0) > 0 
        ? round((($currentMonthStats['present'] ?? 0) / $currentMonthStats['total']) * 100, 1) 
        : 0;
    
    $lastMonthRate = ($lastMonthStats['total'] ?? 0) > 0 
        ? round((($lastMonthStats['present'] ?? 0) / $lastMonthStats['total']) * 100, 1) 
        : 0;
    
    $monthlyComparison = [
        'current' => [
            'label' => date('F Y'),
            'rate' => $currentMonthRate,
            'total' => (int)($currentMonthStats['total'] ?? 0)
        ],
        'last' => [
            'label' => date('F Y', strtotime('-1 month')),
            'rate' => $lastMonthRate,
            'total' => (int)($lastMonthStats['total'] ?? 0)
        ]
    ];
    
    return [
        'pendingCount' => $pendingCount,
        'draftCount' => $draftCount,
        'weeklyActivity' => $weeklyActivity,
        'statusDistribution' => $statusDistribution,
        'coursePerformance' => $coursePerformance,
        'monthlyComparison' => $monthlyComparison
    ];
}, 300); // 5 minutes cache

// Extract cached values
$pendingCount = $dashboardStats['pendingCount'];
$draftCount = $dashboardStats['draftCount'];
$weeklyActivity = $dashboardStats['weeklyActivity'];
$statusDistribution = $dashboardStats['statusDistribution'];
$coursePerformance = $dashboardStats['coursePerformance'];
$monthlyComparison = $dashboardStats['monthlyComparison'];

// Get recent attendance activity
$recentActivity = $db->fetchAll(
    "SELECT ar.*, CONCAT(s.first_name, ' ', s.last_name) as student_name, c.course_name, ar.attendance_date
     FROM attendance_records ar
     JOIN students s ON ar.student_id = s.student_id
     JOIN courses c ON ar.course_id = c.course_id
     WHERE ar.tutor_id = ?
     ORDER BY ar.marked_at DESC
     LIMIT 10",
    [$tutorId]
);

// Motivational quotes for tutors
$quotes = [
    ["Teaching is the one profession that creates all other professions.", "Unknown"],
    ["The art of teaching is the art of assisting discovery.", "Mark Van Doren"],
    ["A good teacher can inspire hope, ignite the imagination, and instill a love of learning.", "Brad Henry"],
    ["Education is not preparation for life; education is life itself.", "John Dewey"],
    ["The influence of a good teacher can never be erased.", "Unknown"]
];
$randomQuote = $quotes[array_rand($quotes)];

clearFlashData();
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
        <?php include __DIR__ . '/../../app/views/components/tutor-sidebar.php'; ?>

        <main class="main-content">
            <!-- Top Navigation Area -->
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>

            <!-- Page Header with Welcome Message -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">Welcome back, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?> 👋</h1>
                    <p class="page-subtitle">Here's your teaching overview for today</p>
                </div>
            </div>

            <!-- Hero Banner with Quote -->
            <div class="hero-banner">
                <span class="hero-label">Quote of the day</span>
                <h2 class="hero-title"><?= htmlspecialchars($randomQuote[0]) ?></h2>
                <p class="hero-author">— <?= htmlspecialchars($randomQuote[1]) ?></p>
                <a href="/tutor/attendance/mark.php" class="hero-btn">
                    Mark Attendance <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="section-header">
                <h3 class="section-title">Overview</h3>
            </div>
            <div class="grid-4 mb-32">
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($totalAssignments) ?></div>
                    <div class="stat-card-label">Assigned Courses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($pendingCount) ?></div>
                    <div class="stat-card-label">Pending Attendance</div>
                </div>
                <div class="stat-card <?= $draftCount > 0 ? 'stat-card-highlight' : '' ?>">
                    <div class="stat-card-icon stat-card-icon-secondary">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="stat-card-value"><?= number_format($draftCount) ?></div>
                    <div class="stat-card-label">Draft Attendance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-card-value"><?= count($recentActivity) ?></div>
                    <div class="stat-card-label">Recent Records</div>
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
                    <div class="grid-2 gap-16">
                        <a href="/tutor/attendance/mark.php" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-check-circle"></i> Mark Attendance
                        </a>
                        <a href="/tutor/attendance/history.php" class="btn btn-secondary btn-block btn-lg">
                            <i class="fas fa-history"></i> View History
                        </a>
                    </div>
                </div>
            </div>

            <!-- Analytics Charts Section -->
            <div class="section-header">
                <h3 class="section-title">Analytics & Insights</h3>
            </div>

            <!-- Monthly Comparison Stats -->
            <div class="content-card mb-24">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-calendar-alt"></i>
                        Monthly Performance
                    </h2>
                </div>
                <div class="card-body">
                    <div class="comparison-stats">
                        <div class="comparison-item">
                            <div class="comparison-label"><?= htmlspecialchars($monthlyComparison['last']['label']) ?></div>
                            <div class="comparison-value"><?= $monthlyComparison['last']['rate'] ?>%</div>
                            <div class="comparison-meta"><?= number_format($monthlyComparison['last']['total']) ?> records</div>
                        </div>
                        <div class="comparison-divider">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                        <div class="comparison-item">
                            <div class="comparison-label"><?= htmlspecialchars($monthlyComparison['current']['label']) ?></div>
                            <div class="comparison-value comparison-value-current"><?= $monthlyComparison['current']['rate'] ?>%</div>
                            <div class="comparison-meta"><?= number_format($monthlyComparison['current']['total']) ?> records</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Grid -->
            <div class="grid-2 gap-24 mb-32">
                <!-- Weekly Marking Activity Chart -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-chart-line"></i>
                            Weekly Marking Activity
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="weeklyActivityChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Status Distribution Chart -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-chart-pie"></i>
                            Attendance Status Distribution
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="statusDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Course Performance Chart (Full Width) -->
            <div class="content-card mb-32">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        Course Performance Overview
                    </h2>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 300px;">
                        <canvas id="coursePerformanceChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Assigned Courses -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">My Assigned Courses</h2>
                    <span class="badge badge-primary"><?= count($assignedCourses) ?> Courses</span>
                </div>
                <?php if (empty($assignedCourses)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-book-open"></i></div>
                        <div class="table-empty-title">No Assigned Courses</div>
                        <div class="table-empty-text">You have no assigned courses yet.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Class Group</th>
                                    <th>Semester</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignedCourses as $course): ?>
                                    <tr>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($course['course_code']) ?></span></td>
                                        <td class="table-cell-name"><?= htmlspecialchars($course['course_name']) ?></td>
                                        <td><?= htmlspecialchars($course['class_group_name']) ?></td>
                                        <td><?= htmlspecialchars($course['semester_name']) ?></td>
                                        <td>
                                            <a href="/tutor/attendance/mark.php?course_id=<?= $course['course_id'] ?>&class_group_id=<?= $course['class_group_id'] ?>" 
                                               class="btn btn-primary btn-sm">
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

            <!-- Recent Activity -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">Recent Activity</h2>
                    <a href="/tutor/attendance/history.php" class="btn btn-ghost btn-sm">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <?php if (empty($recentActivity)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-history"></i></div>
                        <div class="table-empty-title">No Recent Activity</div>
                        <div class="table-empty-text">No recent attendance records.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Course</th>
                                    <th>Student</th>
                                    <th>Status</th>
                                    <th>Marked At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivity as $activity): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($activity['attendance_date'])) ?></td>
                                        <td><?= htmlspecialchars($activity['course_name']) ?></td>
                                        <td class="table-cell-name"><?= htmlspecialchars($activity['student_name']) ?></td>
                                        <td>
                                            <?php
                                            $badgeClass = [
                                                'present' => 'badge-success',
                                                'absent' => 'badge-danger',
                                                'late' => 'badge-warning'
                                            ];
                                            $class = $badgeClass[$activity['attendance_status']] ?? 'badge-secondary';
                                            ?>
                                            <span class="badge <?= $class ?>">
                                                <?= ucfirst(htmlspecialchars($activity['attendance_status'])) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y H:i', strtotime($activity['marked_at'])) ?></td>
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
    
    <style>
        /* Chart Container Styling */
        .chart-container {
            position: relative;
            height: 280px;
            margin: 0;
        }

        /* Comparison Stats Styling */
        .comparison-stats {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 48px;
            padding: 24px;
        }

        .comparison-item {
            text-align: center;
            flex: 1;
            max-width: 200px;
        }

        .comparison-label {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 12px;
            font-weight: 500;
        }

        .comparison-value {
            font-size: 36px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .comparison-value-current {
            color: var(--color-primary);
        }

        .comparison-meta {
            font-size: 13px;
            color: var(--text-tertiary);
        }

        .comparison-divider {
            font-size: 24px;
            color: var(--border-color);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }

            .comparison-stats {
                flex-direction: column;
                gap: 24px;
            }

            .comparison-divider {
                transform: rotate(90deg);
            }
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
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

            // ============================================
            // CHART.JS INITIALIZATION
            // ============================================

            // Chart color palette
            const colors = {
                primary: '#0ea5e9',
                success: '#10b981',
                danger: '#ef4444',
                warning: '#f59e0b',
                info: '#3b82f6',
                purple: '#a855f7',
                pink: '#ec4899'
            };

            // 1. Weekly Marking Activity Chart (Line Chart)
            const weeklyActivityCtx = document.getElementById('weeklyActivityChart');
            if (weeklyActivityCtx) {
                new Chart(weeklyActivityCtx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode(array_column($weeklyActivity, 'date')) ?>,
                        datasets: [{
                            label: 'Records Marked',
                            data: <?= json_encode(array_column($weeklyActivity, 'count')) ?>,
                            borderColor: colors.primary,
                            backgroundColor: 'rgba(14, 165, 233, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: colors.primary,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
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
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                padding: 12,
                                cornerRadius: 8,
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                callbacks: {
                                    label: function(context) {
                                        return 'Records: ' + context.parsed.y;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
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
                const statusData = <?= json_encode($statusDistribution) ?>;
                const totalRecords = statusData.present + statusData.absent + statusData.late;

                new Chart(statusDistributionCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Present', 'Absent', 'Late'],
                        datasets: [{
                            data: [statusData.present, statusData.absent, statusData.late],
                            backgroundColor: [
                                colors.success,
                                colors.danger,
                                colors.warning
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: {
                                        size: 13
                                    },
                                    generateLabels: function(chart) {
                                        const data = chart.data;
                                        return data.labels.map((label, i) => {
                                            const value = data.datasets[0].data[i];
                                            const percentage = totalRecords > 0 ? ((value / totalRecords) * 100).toFixed(1) : 0;
                                            return {
                                                text: `${label}: ${value} (${percentage}%)`,
                                                fillStyle: data.datasets[0].backgroundColor[i],
                                                hidden: false,
                                                index: i
                                            };
                                        });
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                padding: 12,
                                cornerRadius: 8,
                                callbacks: {
                                    label: function(context) {
                                        const value = context.parsed;
                                        const percentage = totalRecords > 0 ? ((value / totalRecords) * 100).toFixed(1) : 0;
                                        return `${context.label}: ${value} (${percentage}%)`;
                                    }
                                }
                            }
                        },
                        cutout: '65%'
                    }
                });
            }

            // 3. Course Performance Chart (Horizontal Bar Chart)
            const coursePerformanceCtx = document.getElementById('coursePerformanceChart');
            if (coursePerformanceCtx) {
                const courseData = <?= json_encode($coursePerformance) ?>;
                const courseLabels = courseData.map(c => c.course_code);
                const courseRates = courseData.map(c => parseFloat(c.rate));

                new Chart(coursePerformanceCtx, {
                    type: 'bar',
                    data: {
                        labels: courseLabels,
                        datasets: [{
                            label: 'Attendance Rate (%)',
                            data: courseRates,
                            backgroundColor: colors.info,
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
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                padding: 12,
                                cornerRadius: 8,
                                callbacks: {
                                    title: function(context) {
                                        const index = context[0].dataIndex;
                                        return courseData[index].course_name;
                                    },
                                    label: function(context) {
                                        const index = context.dataIndex;
                                        const course = courseData[index];
                                        return [
                                            `Rate: ${context.parsed.x}%`,
                                            `Total: ${course.total_records} records`,
                                            `Present: ${course.present_count}`
                                        ];
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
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
        });
    </script>
</body>
</html>
