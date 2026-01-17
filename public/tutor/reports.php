<?php
/**
 * My Reports - Tutor Portal
 * SAKOLA-inspired modern UI design
 * Generate attendance reports for assigned courses
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'My Reports';
$db = Database::getInstance();
$tutorId = Auth::id();

// Get tutor's assigned courses
$assignedCourses = $db->fetchAll(
    "SELECT DISTINCT c.course_id, c.course_code, c.course_name, p.programme_name, l.level_name, s.semester_name
     FROM course_assignments ca
     JOIN courses c ON ca.course_id = c.course_id
     JOIN programmes p ON c.programme_id = p.programme_id
     JOIN levels l ON c.level_id = l.level_id
     JOIN semesters s ON c.semester_id = s.semester_id
     WHERE ca.tutor_id = ? AND ca.status = 'active'
     ORDER BY c.course_code",
    [$tutorId]
);

// Get tutor's assigned class groups
$assignedClassGroups = $db->fetchAll(
    "SELECT DISTINCT cg.class_group_id, cg.class_group_name, p.programme_name, l.level_name
     FROM course_assignments ca
     JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
     JOIN programmes p ON cg.programme_id = p.programme_id
     JOIN levels l ON cg.level_id = l.level_id
     WHERE ca.tutor_id = ? AND ca.status = 'active'
     ORDER BY cg.class_group_name",
    [$tutorId]
);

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
                        <i class="fas fa-chart-bar"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Generate and export attendance reports for your courses</p>
                </div>
                <div class="page-header-actions">
                    <a href="/tutor/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <!-- Reports Grid -->
            <div class="reports-grid">
                <!-- Course Attendance Report -->
                <div class="content-card report-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <span class="card-icon card-icon-primary">
                                <i class="fas fa-book-open"></i>
                            </span>
                            Course Attendance Report
                        </h2>
                    </div>
                    <div class="card-body">
                        <p class="report-description">View attendance statistics for your assigned courses.</p>
                        <form action="/admin/reports/course-report.php" method="GET" target="_blank" class="reportForm">
                            <input type="hidden" name="tutor_id" value="<?= $tutorId ?>">
                            <div class="form-group">
                                <label class="form-label" for="course_select">
                                    <i class="fas fa-book"></i> Course <span class="required">*</span>
                                </label>
                                <select name="course_id" id="course_select" class="form-select" required>
                                    <option value="">Select Course</option>
                                    <?php foreach ($assignedCourses as $course): ?>
                                        <option value="<?= $course['course_id'] ?>">
                                            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="course_date_from">
                                        <i class="fas fa-calendar-alt"></i> Date From
                                    </label>
                                    <input type="date" name="date_from" id="course_date_from" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="course_date_to">
                                        <i class="fas fa-calendar-check"></i> Date To
                                    </label>
                                    <input type="date" name="date_to" id="course_date_to" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                            </div>

                            <div class="report-actions">
                                <button type="submit" name="format" value="html" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button type="submit" name="format" value="pdf" class="btn btn-success">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                                <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                    <i class="fas fa-file-csv"></i> CSV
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
                        <p class="report-description">Generate attendance summary for your assigned class groups.</p>
                        <form action="/admin/reports/class-report.php" method="GET" target="_blank" class="reportForm">
                            <input type="hidden" name="tutor_id" value="<?= $tutorId ?>">
                            <div class="form-group">
                                <label class="form-label" for="class_group_select">
                                    <i class="fas fa-user-friends"></i> Class Group <span class="required">*</span>
                                </label>
                                <select name="class_group_id" id="class_group_select" class="form-select" required>
                                    <option value="">Select Class Group</option>
                                    <?php foreach ($assignedClassGroups as $group): ?>
                                        <option value="<?= $group['class_group_id'] ?>">
                                            <?= htmlspecialchars($group['class_group_name'] . ' - ' . $group['programme_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="class_date_from">
                                        <i class="fas fa-calendar-alt"></i> Date From
                                    </label>
                                    <input type="date" name="date_from" id="class_date_from" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="class_date_to">
                                        <i class="fas fa-calendar-check"></i> Date To
                                    </label>
                                    <input type="date" name="date_to" id="class_date_to" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                            </div>

                            <div class="report-actions">
                                <button type="submit" name="format" value="html" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button type="submit" name="format" value="pdf" class="btn btn-success">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                                <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                    <i class="fas fa-file-csv"></i> CSV
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Student Attendance Report -->
                <div class="content-card report-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <span class="card-icon card-icon-info">
                                <i class="fas fa-user-graduate"></i>
                            </span>
                            Student Attendance Report
                        </h2>
                    </div>
                    <div class="card-body">
                        <p class="report-description">Generate detailed attendance reports for students in your classes.</p>
                        <form action="/admin/reports/student-report.php" method="GET" target="_blank" class="reportForm">
                            <input type="hidden" name="tutor_id" value="<?= $tutorId ?>">
                            <div class="form-group">
                                <label class="form-label" for="student_class_group">
                                    <i class="fas fa-user-friends"></i> Class Group
                                </label>
                                <select name="class_group_id" id="student_class_group" class="form-select">
                                    <option value="">Select Class Group</option>
                                    <?php foreach ($assignedClassGroups as $group): ?>
                                        <option value="<?= $group['class_group_id'] ?>">
                                            <?= htmlspecialchars($group['class_group_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="student_date_from">
                                        <i class="fas fa-calendar-alt"></i> Date From
                                    </label>
                                    <input type="date" name="date_from" id="student_date_from" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_date_to">
                                        <i class="fas fa-calendar-check"></i> Date To
                                    </label>
                                    <input type="date" name="date_to" id="student_date_to" class="form-input" max="<?= date('Y-m-d') ?>">
                                </div>
                            </div>

                            <div class="report-actions">
                                <button type="submit" name="format" value="html" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button type="submit" name="format" value="pdf" class="btn btn-success">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                                <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                    <i class="fas fa-file-csv"></i> CSV
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Daily Summary Report -->
                <div class="content-card report-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <span class="card-icon card-icon-warning">
                                <i class="fas fa-calendar-day"></i>
                            </span>
                            Daily Summary Report
                        </h2>
                    </div>
                    <div class="card-body">
                        <p class="report-description">Get a quick overview of attendance for a specific date in your courses.</p>
                        <form action="/admin/reports/daily-report.php" method="GET" target="_blank" class="reportForm">
                            <input type="hidden" name="tutor_id" value="<?= $tutorId ?>">
                            <div class="form-group">
                                <label class="form-label" for="daily_date">
                                    <i class="fas fa-calendar"></i> Date <span class="required">*</span>
                                </label>
                                <input type="date" name="date" id="daily_date" class="form-input" 
                                       value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="report-actions">
                                <button type="submit" name="format" value="html" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button type="submit" name="format" value="pdf" class="btn btn-success">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                                <button type="submit" name="format" value="csv" class="btn btn-secondary">
                                    <i class="fas fa-file-csv"></i> CSV
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Info Card -->
            <div class="content-card">
                <div class="card-body">
                    <div class="alert alert-info" style="margin: 0;">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <strong>Report Formats:</strong> You can view reports in your browser (HTML), download as PDF for printing, or export to CSV for further analysis in spreadsheet applications.
                        </div>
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
            margin-bottom: 24px;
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
            color: var(--color-text-secondary);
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
        
        .report-actions {
            display: flex;
            gap: 8px;
            margin-top: 20px;
        }
        
        .report-actions .btn {
            flex: 1;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .form-input.error,
        .form-select.error {
            border-color: var(--color-error);
            background-color: rgba(239, 68, 68, 0.05);
        }
        
        .required {
            color: var(--color-error);
        }
        
        @media (max-width: 768px) {
            .reports-grid {
                grid-template-columns: 1fr;
            }
            
            .report-actions {
                flex-direction: column;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
