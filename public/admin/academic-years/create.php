<?php
/**
 * Create Academic Year
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Add Academic Year';
$db = Database::getInstance();
$errors = [];
$formData = [
    'year_code' => '',
    'year_name' => '',
    'start_date' => '',
    'end_date' => '',
    'is_current' => false,
    'status' => 'active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData['year_code'] = sanitize($_POST['year_code'] ?? '');
        $formData['year_name'] = sanitize($_POST['year_name'] ?? '');
        $formData['start_date'] = $_POST['start_date'] ?? '';
        $formData['end_date'] = $_POST['end_date'] ?? '';
        $formData['is_current'] = isset($_POST['is_current']);
        $formData['status'] = $_POST['status'] ?? 'active';
        
        // Validation
        if (empty($formData['year_code'])) {
            $errors[] = 'Year code is required.';
        }
        
        if (empty($formData['year_name'])) {
            $errors[] = 'Year name is required.';
        }
        
        if (empty($formData['start_date'])) {
            $errors[] = 'Start date is required.';
        }
        
        if (empty($formData['end_date'])) {
            $errors[] = 'End date is required.';
        }
        
        if ($formData['start_date'] && $formData['end_date'] && $formData['start_date'] >= $formData['end_date']) {
            $errors[] = 'End date must be after start date.';
        }
        
        // Check if year code exists
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE year_code = ?", [$formData['year_code']]);
            if ($existing) {
                $errors[] = 'This year code already exists.';
            }
        }
        
        // If setting as current, unset other current years
        if (empty($errors) && $formData['is_current']) {
            $db->execute("UPDATE academic_years SET is_current = FALSE WHERE is_current = TRUE");
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "INSERT INTO academic_years (year_code, year_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?)",
                    [$formData['year_code'], $formData['year_name'], $formData['start_date'], $formData['end_date'], $formData['is_current'], $formData['status']]
                );
                
                Auth::logAction('create', 'academic_years', $db->getConnection()->lastInsertId(), "Created academic year: {$formData['year_name']}");
                $_SESSION['success'] = "Academic year '{$formData['year_name']}' has been created successfully!";
                redirect('/admin/academic-years.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create academic year. Please try again.';
            }
        }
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
                        <span>Add</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Create a new academic year</p>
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
                                       value="<?= htmlspecialchars($formData['year_code']) ?>" 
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
                                       value="<?= htmlspecialchars($formData['year_name']) ?>" 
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
                                       value="<?= htmlspecialchars($formData['start_date']) ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($formData['end_date']) ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="archived" <?= $formData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Set as Current Year</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $formData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Mark this as the current academic year</span>
                                </label>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Create Academic Year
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
 * Create Academic Year
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Add Academic Year';
$db = Database::getInstance();
$errors = [];
$formData = [
    'year_code' => '',
    'year_name' => '',
    'start_date' => '',
    'end_date' => '',
    'is_current' => false,
    'status' => 'active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData['year_code'] = sanitize($_POST['year_code'] ?? '');
        $formData['year_name'] = sanitize($_POST['year_name'] ?? '');
        $formData['start_date'] = $_POST['start_date'] ?? '';
        $formData['end_date'] = $_POST['end_date'] ?? '';
        $formData['is_current'] = isset($_POST['is_current']);
        $formData['status'] = $_POST['status'] ?? 'active';
        
        // Validation
        if (empty($formData['year_code'])) {
            $errors[] = 'Year code is required.';
        }
        
        if (empty($formData['year_name'])) {
            $errors[] = 'Year name is required.';
        }
        
        if (empty($formData['start_date'])) {
            $errors[] = 'Start date is required.';
        }
        
        if (empty($formData['end_date'])) {
            $errors[] = 'End date is required.';
        }
        
        if ($formData['start_date'] && $formData['end_date'] && $formData['start_date'] >= $formData['end_date']) {
            $errors[] = 'End date must be after start date.';
        }
        
        // Check if year code exists
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE year_code = ?", [$formData['year_code']]);
            if ($existing) {
                $errors[] = 'This year code already exists.';
            }
        }
        
        // If setting as current, unset other current years
        if (empty($errors) && $formData['is_current']) {
            $db->execute("UPDATE academic_years SET is_current = FALSE WHERE is_current = TRUE");
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "INSERT INTO academic_years (year_code, year_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?)",
                    [$formData['year_code'], $formData['year_name'], $formData['start_date'], $formData['end_date'], $formData['is_current'], $formData['status']]
                );
                
                Auth::logAction('create', 'academic_years', $db->getConnection()->lastInsertId(), "Created academic year: {$formData['year_name']}");
                $_SESSION['success'] = "Academic year '{$formData['year_name']}' has been created successfully!";
                redirect('/admin/academic-years.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create academic year. Please try again.';
            }
        }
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
                        <span>Add</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Create a new academic year</p>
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
                                       value="<?= htmlspecialchars($formData['year_code']) ?>" 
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
                                       value="<?= htmlspecialchars($formData['year_name']) ?>" 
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
                                       value="<?= htmlspecialchars($formData['start_date']) ?>" 
                                       required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="end_date">End Date</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       class="form-input" 
                                       value="<?= htmlspecialchars($formData['end_date']) ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="archived" <?= $formData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Set as Current Year</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $formData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Mark this as the current academic year</span>
                                </label>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Create Academic Year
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
