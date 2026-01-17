<?php
require_once __DIR__ . '/../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$pageTitle = 'Attendance Reports';

$db = Database::getInstance();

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
$courses = $db->fetchAll("SELECT * FROM courses ORDER BY course_code");
$classGroups = $db->fetchAll("SELECT * FROM class_groups ORDER BY class_group_name");
?>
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
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-chart-bar"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Generate and export attendance reports</p>
                </div>
            </div>

                <!-- Reports Grid -->
                <div class="reports-grid">
                    <!-- Student Attendance Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-primary">
                                    <i class="fas fa-user-graduate"></i>
                                </span>
                                Student Attendance Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">Generate detailed attendance reports for individual students or groups of students.</p>
                            <form action="reports/student-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-group">
                                    <label class="form-label" for="student_programme">Programme</label>
                                    <select name="programme_id" id="student_programme" class="form-select">
                                        <option value="">All Programmes</option>
                                        <?php foreach ($programmes as $prog): ?>
                                            <option value="<?= $prog['programme_id'] ?>">
                                                <?= htmlspecialchars($prog['programme_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="student_level">Level</label>
                                    <select name="level_id" id="student_level" class="form-select">
                                        <option value="">All Levels</option>
                                        <?php foreach ($levels as $level): ?>
                                            <option value="<?= $level['level_id'] ?>">
                                                <?= htmlspecialchars($level['level_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="student_date_from">Date From</label>
                                        <input type="date" name="date_from" id="student_date_from" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="student_date_to">Date To</label>
                                        <input type="date" name="date_to" id="student_date_to" class="form-input">
                                    </div>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Course Attendance Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-info">
                                    <i class="fas fa-book-open"></i>
                                </span>
                                Course Attendance Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">View attendance statistics for specific courses across all enrolled students.</p>
                            <form action="reports/course-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-group">
                                    <label class="form-label" for="course_select">Course <span class="required">*</span></label>
                                    <select name="course_id" id="course_select" class="form-select" required>
                                        <option value="">Select Course</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?= $course['course_id'] ?>">
                                                <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="course_date_from">Date From</label>
                                        <input type="date" name="date_from" id="course_date_from" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="course_date_to">Date To</label>
                                        <input type="date" name="date_to" id="course_date_to" class="form-input">
                                    </div>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Class Group Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-success">
                                    <i class="fas fa-users"></i>
                                </span>
                                Class Group Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">Generate attendance summary for entire class groups.</p>
                            <form action="reports/class-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-group">
                                    <label class="form-label" for="class_group_select">Class Group <span class="required">*</span></label>
                                    <select name="class_group_id" id="class_group_select" class="form-select" required>
                                        <option value="">Select Class Group</option>
                                        <?php foreach ($classGroups as $group): ?>
                                            <option value="<?= $group['class_group_id'] ?>">
                                                <?= htmlspecialchars($group['class_group_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="class_date_from">Date From</label>
                                        <input type="date" name="date_from" id="class_date_from" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="class_date_to">Date To</label>
                                        <input type="date" name="date_to" id="class_date_to" class="form-input">
                                    </div>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Compliance Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </span>
                                Compliance Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">Identify students who are below the minimum attendance threshold.</p>
                            <form action="reports/compliance-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-group">
                                    <label class="form-label" for="compliance_semester">Semester</label>
                                    <select name="semester_id" id="compliance_semester" class="form-select">
                                        <option value="">All Semesters</option>
                                        <?php foreach ($semesters as $sem): ?>
                                            <option value="<?= $sem['semester_id'] ?>">
                                                <?= htmlspecialchars($sem['year_name'] . ' - ' . $sem['semester_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="compliance_threshold">Threshold (%)</label>
                                    <input type="number" name="threshold" id="compliance_threshold" 
                                           class="form-input" value="75" min="0" max="100" step="1">
                                    <p class="form-helper">Show students below this attendance percentage</p>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Tutor Performance Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-secondary">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </span>
                                Tutor Performance Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">View attendance marking statistics and tutor activity.</p>
                            <form action="reports/tutor-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="tutor_date_from">Date From</label>
                                        <input type="date" name="date_from" id="tutor_date_from" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="tutor_date_to">Date To</label>
                                        <input type="date" name="date_to" id="tutor_date_to" class="form-input">
                                    </div>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Task Performance Report -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-info">
                                    <i class="fas fa-tasks"></i>
                                </span>
                                Task Performance Report
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">Analyze tutor performance on assigned tasks, including completion rates and timeliness.</p>
                            <form action="reports/task-performance.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="task_date_from">Date From</label>
                                        <input type="date" name="date_from" id="task_date_from" class="form-input" value="<?= date('Y-m-01') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="task_date_to">Date To</label>
                                        <input type="date" name="date_to" id="task_date_to" class="form-input" value="<?= date('Y-m-t') ?>">
                                    </div>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Daily Attendance Summary -->
                    <div class="content-card report-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="card-icon card-icon-primary">
                                    <i class="fas fa-calendar-day"></i>
                                </span>
                                Daily Attendance Summary
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="report-description">Get a quick overview of attendance for a specific date.</p>
                            <form action="reports/daily-report.php" method="GET" target="_blank" class="reportForm">
                                <div class="form-group">
                                    <label class="form-label" for="daily_date">Date <span class="required">*</span></label>
                                    <input type="date" name="date" id="daily_date" class="form-input" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>

                                <div class="report-actions">
                                    <button type="submit" name="format" value="html" class="btn btn-primary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </button>
                                    <button type="submit" name="format" value="pdf" class="btn btn-success">
                                        <i class="fas fa-file-pdf"></i>
                                        PDF
                                    </button>
                                    <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                        <i class="fas fa-file-csv"></i>
                                        CSV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Set date constraints for date inputs
            const dateInputs = document.querySelectorAll('input[type="date"]');
            const today = new Date().toISOString().split('T')[0];
            
            dateInputs.forEach(function(input) {
                // Set max date to today for all date inputs
                input.setAttribute('max', today);
                
                // Add validation for date ranges
                const form = input.closest('form');
                if (form) {
                    const dateFrom = form.querySelector('[name="date_from"]');
                    const dateTo = form.querySelector('[name="date_to"]');
                    
                    if (dateFrom && dateTo) {
                        dateFrom.addEventListener('change', function() {
                            dateTo.setAttribute('min', this.value);
                        });
                        
                        dateTo.addEventListener('change', function() {
                            dateFrom.setAttribute('max', this.value);
                        });
                    }
                }
            });
            
            // Add loading states to report generation buttons
            const reportForms = document.querySelectorAll('.reportForm');
            reportForms.forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    const submitBtn = e.submitter;
                    if (submitBtn) {
                        const originalContent = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
                        submitBtn.disabled = true;
                        
                        // Re-enable after 3 seconds (report opens in new tab)
                        setTimeout(function() {
                            submitBtn.innerHTML = originalContent;
                            submitBtn.disabled = false;
                        }, 3000);
                    }
                });
            });
            
            // Form validation for required fields
            const forms = document.querySelectorAll('form');
            forms.forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    const requiredFields = form.querySelectorAll('[required]');
                    let isValid = true;
                    
                    requiredFields.forEach(function(field) {
                        if (!field.value) {
                            field.classList.add('error');
                            isValid = false;
                        } else {
                            field.classList.remove('error');
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Please fill in all required fields');
                    }
                });
            });
        });
    </script>
    
    <style>
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }
        
        .report-card {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .report-card .card-body {
            flex: 1;
        }
        
        .report-description {
            color: var(--color-gray-600);
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .card-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            margin-right: 12px;
        }
        
        .card-icon-primary {
            background: rgba(14, 165, 233, 0.1);
            color: #0EA5E9;
        }
        
        .card-icon-info {
            background: rgba(59, 130, 246, 0.1);
            color: #3B82F6;
        }
        
        .card-icon-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10B981;
        }
        
        .card-icon-warning {
            background: rgba(245, 158, 11, 0.1);
            color: #F59E0B;
        }
        
        .card-icon-secondary {
            background: rgba(107, 114, 128, 0.1);
            color: #6B7280;
        }
        
        .report-actions {
            display: flex;
            gap: 8px;
            margin-top: 20px;
        }
        
        .report-actions .btn {
            flex: 1;
        }
        
        .form-input.error,
        .form-select.error {
            border-color: var(--color-danger);
            background-color: rgba(239, 68, 68, 0.05);
        }
        
        @media (max-width: 768px) {
            .reports-grid {
                grid-template-columns: 1fr;
            }
            
            .report-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
