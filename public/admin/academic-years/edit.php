<?php
/**
 * Edit Academic Year
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Edit Academic Year';
$db = Database::getInstance();
$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $yearCode = sanitize($_POST['year_code'] ?? '');
        $yearName = sanitize($_POST['year_name'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $isCurrent = isset($_POST['is_current']);
        $status = $_POST['status'] ?? 'active';
        
        // Validation
        if (empty($yearCode)) {
            $errors[] = 'Year code is required.';
        }
        
        if (empty($yearName)) {
            $errors[] = 'Year name is required.';
        }
        
        if (empty($startDate)) {
            $errors[] = 'Start date is required.';
        }
        
        if (empty($endDate)) {
            $errors[] = 'End date is required.';
        }
        
        if ($startDate && $endDate && $startDate >= $endDate) {
            $errors[] = 'End date must be after start date.';
        }
        
        // Check if year code exists for another year
        if (empty($errors) && $yearCode !== $yearData['year_code']) {
            $existing = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE year_code = ? AND academic_year_id != ?", [$yearCode, $yearId]);
            if ($existing) {
                $errors[] = 'This year code already exists.';
            }
        }
        
        // If setting as current, unset other current years
        if (empty($errors) && $isCurrent) {
            $db->execute("UPDATE academic_years SET is_current = FALSE WHERE is_current = TRUE AND academic_year_id != ?", [$yearId]);
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "UPDATE academic_years SET year_code = ?, year_name = ?, start_date = ?, end_date = ?, is_current = ?, status = ? WHERE academic_year_id = ?",
                    [$yearCode, $yearName, $startDate, $endDate, $isCurrent, $status, $yearId]
                );
                
                Auth::logAction('update', 'academic_years', $yearId, "Updated academic year: $yearName");
                $_SESSION['success'] = "Academic year '$yearName' has been updated successfully!";
                redirect('/admin/academic-years.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update academic year. Please try again.';
            }
        }
        
        // Update form data for display
        $yearData['year_code'] = $yearCode;
        $yearData['year_name'] = $yearName;
        $yearData['start_date'] = $startDate;
        $yearData['end_date'] = $endDate;
        $yearData['is_current'] = $isCurrent;
        $yearData['status'] = $status;
    }
}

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
                        <span>Edit</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Modify academic year details</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/academic-years.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <strong>Please fix the following errors:</strong>
                        <ul style="margin: 8px 0 0 16px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-calendar"></i> Academic Year Information</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="" novalidate>
                        <?= csrf_field() ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="year_code">Year Code</label>
                                <input type="text" 
                                       id="year_code" 
                                       name="year_code" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['year_code']) ?>" 
                                       placeholder="e.g., 2024-2025"
                                       required>
                                <p class="form-helper">Unique identifier for the academic year</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="year_name">Year Name</label>
                                <input type="text" 
                                       id="year_name" 
                                       name="year_name" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['year_name']) ?>" 
                                       placeholder="e.g., Academic Year 2024/2025"
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="start_date">Start Date</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['start_date']) ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['end_date']) ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= $yearData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="archived" <?= $yearData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Set as Current Year</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $yearData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Mark this as the current academic year</span>
                                </label>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="/admin/academic-years.php" class="btn btn-ghost btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
<?php
/**
 * Edit Academic Year
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Edit Academic Year';
$db = Database::getInstance();
$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $yearCode = sanitize($_POST['year_code'] ?? '');
        $yearName = sanitize($_POST['year_name'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $isCurrent = isset($_POST['is_current']);
        $status = $_POST['status'] ?? 'active';
        
        // Validation
        if (empty($yearCode)) {
            $errors[] = 'Year code is required.';
        }
        
        if (empty($yearName)) {
            $errors[] = 'Year name is required.';
        }
        
        if (empty($startDate)) {
            $errors[] = 'Start date is required.';
        }
        
        if (empty($endDate)) {
            $errors[] = 'End date is required.';
        }
        
        if ($startDate && $endDate && $startDate >= $endDate) {
            $errors[] = 'End date must be after start date.';
        }
        
        // Check if year code exists for another year
        if (empty($errors) && $yearCode !== $yearData['year_code']) {
            $existing = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE year_code = ? AND academic_year_id != ?", [$yearCode, $yearId]);
            if ($existing) {
                $errors[] = 'This year code already exists.';
            }
        }
        
        // If setting as current, unset other current years
        if (empty($errors) && $isCurrent) {
            $db->execute("UPDATE academic_years SET is_current = FALSE WHERE is_current = TRUE AND academic_year_id != ?", [$yearId]);
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "UPDATE academic_years SET year_code = ?, year_name = ?, start_date = ?, end_date = ?, is_current = ?, status = ? WHERE academic_year_id = ?",
                    [$yearCode, $yearName, $startDate, $endDate, $isCurrent, $status, $yearId]
                );
                
                Auth::logAction('update', 'academic_years', $yearId, "Updated academic year: $yearName");
                $_SESSION['success'] = "Academic year '$yearName' has been updated successfully!";
                redirect('/admin/academic-years.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update academic year. Please try again.';
            }
        }
        
        // Update form data for display
        $yearData['year_code'] = $yearCode;
        $yearData['year_name'] = $yearName;
        $yearData['start_date'] = $startDate;
        $yearData['end_date'] = $endDate;
        $yearData['is_current'] = $isCurrent;
        $yearData['status'] = $status;
    }
}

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
                        <span>Edit</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Modify academic year details</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/academic-years.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <strong>Please fix the following errors:</strong>
                        <ul style="margin: 8px 0 0 16px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-calendar"></i> Academic Year Information</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="" novalidate>
                        <?= csrf_field() ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="year_code">Year Code</label>
                                <input type="text" 
                                       id="year_code" 
                                       name="year_code" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['year_code']) ?>" 
                                       placeholder="e.g., 2024-2025"
                                       required>
                                <p class="form-helper">Unique identifier for the academic year</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="year_name">Year Name</label>
                                <input type="text" 
                                       id="year_name" 
                                       name="year_name" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['year_name']) ?>" 
                                       placeholder="e.g., Academic Year 2024/2025"
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="start_date">Start Date</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['start_date']) ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($yearData['end_date']) ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= $yearData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="archived" <?= $yearData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Set as Current Year</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $yearData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Mark this as the current academic year</span>
                                </label>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="/admin/academic-years.php" class="btn btn-ghost btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
