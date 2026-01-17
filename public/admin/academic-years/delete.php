<?php
/**
 * Delete Academic Year Handler
 * Handles academic year deletion with safety checks
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get year ID from URL
$yearId = $_GET['id'] ?? null;

if (!$yearId) {
    $_SESSION['error'] = 'No academic year ID provided.';
    redirect('/admin/academic-years.php');
}

// Get year data
$yearData = $db->fetchOne("SELECT * FROM academic_years WHERE academic_year_id = ?", [$yearId]);

if (!$yearData) {
    $_SESSION['error'] = 'Academic year not found.';
    redirect('/admin/academic-years.php');
}

// Check if this is a confirmation request (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect('/admin/academic-years.php');
    }
    
    try {
        // Check for related records
        $hasSemesters = $db->fetchOne(
            "SELECT COUNT(*) as count FROM semesters WHERE academic_year_id = ?",
            [$yearId]
        )['count'] > 0;
        
        $hasClassGroups = $db->fetchOne(
            "SELECT COUNT(*) as count FROM class_groups WHERE academic_year_id = ?",
            [$yearId]
        )['count'] > 0;
        
        if ($hasSemesters || $hasClassGroups) {
            $_SESSION['error'] = "Cannot delete academic year '{$yearData['year_name']}' because it has related semesters or class groups. Please delete them first.";
            redirect('/admin/academic-years.php');
        }
        
        // Delete the academic year
        $db->execute("DELETE FROM academic_years WHERE academic_year_id = ?", [$yearId]);
        
        Auth::logAction('delete', 'academic_years', $yearId, "Deleted academic year: {$yearData['year_name']}");
        $_SESSION['success'] = "Academic year '{$yearData['year_name']}' has been deleted successfully!";
        redirect('/admin/academic-years.php');
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete academic year. Please try again.';
        redirect('/admin/academic-years.php');
    }
}

// Show confirmation page for GET request
$pageTitle = 'Delete Academic Year';

// Check for related records to inform user
$semesterCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM semesters WHERE academic_year_id = ?",
    [$yearId]
)['count'] ?? 0;

$classGroupCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM class_groups WHERE academic_year_id = ?",
    [$yearId]
)['count'] ?? 0;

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
                        <a href="/admin/academic-years.php">Academic Years</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Delete</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-trash-alt" style="color: var(--color-error);"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Confirm deletion of academic year</p>
                </div>
            </div>

            <div class="delete-confirmation-container">
                <div class="content-card card-danger-border">
                    <div class="card-header card-header-danger">
                        <span><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</span>
                    </div>
                    <div class="card-body">
                        <div class="year-info-box">
                            <div class="year-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="year-details">
                                <h3><?= htmlspecialchars($yearData['year_name']) ?></h3>
                                <p class="year-code"><?= htmlspecialchars($yearData['year_code']) ?></p>
                                <p class="year-dates">
                                    <?= formatDateTime($yearData['start_date'], 'M d, Y') ?> - 
                                    <?= formatDateTime($yearData['end_date'], 'M d, Y') ?>
                                </p>
                                <span class="badge <?= $yearData['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= strtoupper($yearData['status']) ?>
                                </span>
                                <?php if ($yearData['is_current']): ?>
                                    <span class="badge badge-primary">CURRENT</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($semesterCount > 0 || $classGroupCount > 0): ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div>
                                    <strong>Cannot Delete:</strong> This academic year has related records.
                                    <br><br>
                                    <span class="text-danger">
                                        <i class="fas fa-info-circle"></i>
                                        This academic year has:
                                        <?php if ($semesterCount > 0): ?>
                                            <strong><?= number_format($semesterCount) ?></strong> semester(s)
                                        <?php endif; ?>
                                        <?php if ($classGroupCount > 0): ?>
                                            <?= $semesterCount > 0 ? 'and' : '' ?>
                                            <strong><?= number_format($classGroupCount) ?></strong> class group(s)
                                        <?php endif; ?>
                                        <br>
                                        Please delete these records first before deleting this academic year.
                                    </span>
                                </div>
                            </div>
                            <div class="form-actions">
                                <a href="/admin/academic-years.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-arrow-left"></i> Back to Academic Years
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div>
                                    <strong>Warning:</strong> You are about to delete this academic year.
                                    <br><br>
                                    <span class="text-danger">
                                        This action is <strong>permanent</strong> and cannot be undone.
                                    </span>
                                </div>
                            </div>

                            <form method="POST" action="" class="delete-form">
                                <?= csrf_field() ?>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-danger btn-lg">
                                        <i class="fas fa-trash"></i> Delete Academic Year
                                    </button>
                                    <a href="/admin/academic-years.php" class="btn btn-secondary btn-lg">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>

    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            margin-bottom: var(--space-8);
        }
        
        .breadcrumb a {
            color: var(--color-text-secondary);
            text-decoration: none;
            transition: color var(--duration-fast);
        }
        
        .breadcrumb a:hover {
            color: var(--color-primary);
        }
        
        .breadcrumb i {
            font-size: 10px;
            color: var(--color-text-disabled);
        }

        .delete-confirmation-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card-danger-border {
            border: 2px solid var(--color-error-light);
        }

        .card-header-danger {
            background: linear-gradient(135deg, var(--color-error), var(--color-error-dark));
            color: white;
        }
        
        .card-header-danger span {
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .year-info-box {
            display: flex;
            align-items: center;
            gap: var(--space-20);
            padding: var(--space-24);
            background: var(--color-gray-50);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
        }

        .year-icon {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-full);
            background: var(--color-gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--color-text-secondary);
        }

        .year-details h3 {
            font-family: var(--font-secondary);
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0 0 var(--space-4);
        }

        .year-code, .year-dates {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            margin: 0 0 var(--space-12);
        }

        .year-details .badge {
            margin-right: var(--space-8);
        }

        .warning-message {
            display: flex;
            gap: var(--space-16);
            padding: var(--space-20);
            background: #FEF3C7;
            border: 1px solid var(--color-warning);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
            font-size: var(--font-size-14);
            line-height: 1.6;
        }

        .warning-message > i {
            font-size: 24px;
            color: var(--color-warning);
            flex-shrink: 0;
        }

        .text-danger {
            color: var(--color-error);
        }

        .delete-form .form-actions {
            display: flex;
            gap: var(--space-16);
            justify-content: flex-start;
        }
    </style>
</body>
</html>
<?php
/**
 * Delete Academic Year Handler
 * Handles academic year deletion with safety checks
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get year ID from URL
$yearId = $_GET['id'] ?? null;

if (!$yearId) {
    $_SESSION['error'] = 'No academic year ID provided.';
    redirect('/admin/academic-years.php');
}

// Get year data
$yearData = $db->fetchOne("SELECT * FROM academic_years WHERE academic_year_id = ?", [$yearId]);

if (!$yearData) {
    $_SESSION['error'] = 'Academic year not found.';
    redirect('/admin/academic-years.php');
}

// Check if this is a confirmation request (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect('/admin/academic-years.php');
    }
    
    try {
        // Check for related records
        $hasSemesters = $db->fetchOne(
            "SELECT COUNT(*) as count FROM semesters WHERE academic_year_id = ?",
            [$yearId]
        )['count'] > 0;
        
        $hasClassGroups = $db->fetchOne(
            "SELECT COUNT(*) as count FROM class_groups WHERE academic_year_id = ?",
            [$yearId]
        )['count'] > 0;
        
        if ($hasSemesters || $hasClassGroups) {
            $_SESSION['error'] = "Cannot delete academic year '{$yearData['year_name']}' because it has related semesters or class groups. Please delete them first.";
            redirect('/admin/academic-years.php');
        }
        
        // Delete the academic year
        $db->execute("DELETE FROM academic_years WHERE academic_year_id = ?", [$yearId]);
        
        Auth::logAction('delete', 'academic_years', $yearId, "Deleted academic year: {$yearData['year_name']}");
        $_SESSION['success'] = "Academic year '{$yearData['year_name']}' has been deleted successfully!";
        redirect('/admin/academic-years.php');
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete academic year. Please try again.';
        redirect('/admin/academic-years.php');
    }
}

// Show confirmation page for GET request
$pageTitle = 'Delete Academic Year';

// Check for related records to inform user
$semesterCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM semesters WHERE academic_year_id = ?",
    [$yearId]
)['count'] ?? 0;

$classGroupCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM class_groups WHERE academic_year_id = ?",
    [$yearId]
)['count'] ?? 0;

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
                        <a href="/admin/academic-years.php">Academic Years</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Delete</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-trash-alt" style="color: var(--color-error);"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Confirm deletion of academic year</p>
                </div>
            </div>

            <div class="delete-confirmation-container">
                <div class="content-card card-danger-border">
                    <div class="card-header card-header-danger">
                        <span><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</span>
                    </div>
                    <div class="card-body">
                        <div class="year-info-box">
                            <div class="year-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="year-details">
                                <h3><?= htmlspecialchars($yearData['year_name']) ?></h3>
                                <p class="year-code"><?= htmlspecialchars($yearData['year_code']) ?></p>
                                <p class="year-dates">
                                    <?= formatDateTime($yearData['start_date'], 'M d, Y') ?> - 
                                    <?= formatDateTime($yearData['end_date'], 'M d, Y') ?>
                                </p>
                                <span class="badge <?= $yearData['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= strtoupper($yearData['status']) ?>
                                </span>
                                <?php if ($yearData['is_current']): ?>
                                    <span class="badge badge-primary">CURRENT</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($semesterCount > 0 || $classGroupCount > 0): ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div>
                                    <strong>Cannot Delete:</strong> This academic year has related records.
                                    <br><br>
                                    <span class="text-danger">
                                        <i class="fas fa-info-circle"></i>
                                        This academic year has:
                                        <?php if ($semesterCount > 0): ?>
                                            <strong><?= number_format($semesterCount) ?></strong> semester(s)
                                        <?php endif; ?>
                                        <?php if ($classGroupCount > 0): ?>
                                            <?= $semesterCount > 0 ? 'and' : '' ?>
                                            <strong><?= number_format($classGroupCount) ?></strong> class group(s)
                                        <?php endif; ?>
                                        <br>
                                        Please delete these records first before deleting this academic year.
                                    </span>
                                </div>
                            </div>
                            <div class="form-actions">
                                <a href="/admin/academic-years.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-arrow-left"></i> Back to Academic Years
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div>
                                    <strong>Warning:</strong> You are about to delete this academic year.
                                    <br><br>
                                    <span class="text-danger">
                                        This action is <strong>permanent</strong> and cannot be undone.
                                    </span>
                                </div>
                            </div>

                            <form method="POST" action="" class="delete-form">
                                <?= csrf_field() ?>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-danger btn-lg">
                                        <i class="fas fa-trash"></i> Delete Academic Year
                                    </button>
                                    <a href="/admin/academic-years.php" class="btn btn-secondary btn-lg">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>

    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            margin-bottom: var(--space-8);
        }
        
        .breadcrumb a {
            color: var(--color-text-secondary);
            text-decoration: none;
            transition: color var(--duration-fast);
        }
        
        .breadcrumb a:hover {
            color: var(--color-primary);
        }
        
        .breadcrumb i {
            font-size: 10px;
            color: var(--color-text-disabled);
        }

        .delete-confirmation-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card-danger-border {
            border: 2px solid var(--color-error-light);
        }

        .card-header-danger {
            background: linear-gradient(135deg, var(--color-error), var(--color-error-dark));
            color: white;
        }
        
        .card-header-danger span {
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .year-info-box {
            display: flex;
            align-items: center;
            gap: var(--space-20);
            padding: var(--space-24);
            background: var(--color-gray-50);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
        }

        .year-icon {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-full);
            background: var(--color-gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--color-text-secondary);
        }

        .year-details h3 {
            font-family: var(--font-secondary);
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0 0 var(--space-4);
        }

        .year-code, .year-dates {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            margin: 0 0 var(--space-12);
        }

        .year-details .badge {
            margin-right: var(--space-8);
        }

        .warning-message {
            display: flex;
            gap: var(--space-16);
            padding: var(--space-20);
            background: #FEF3C7;
            border: 1px solid var(--color-warning);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
            font-size: var(--font-size-14);
            line-height: 1.6;
        }

        .warning-message > i {
            font-size: 24px;
            color: var(--color-warning);
            flex-shrink: 0;
        }

        .text-danger {
            color: var(--color-error);
        }

        .delete-form .form-actions {
            display: flex;
            gap: var(--space-16);
            justify-content: flex-start;
        }
    </style>
</body>
</html>
