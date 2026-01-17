<?php
/**
 * Create Programme
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Create Programme';
$errors = [];

// Form data with defaults
$formData = [
    'programme_code' => '',
    'programme_name' => '',
    'description' => '',
    'duration_years' => 3,
    'status' => 'active'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        // Get form data
        $formData['programme_code'] = strtoupper(sanitize($_POST['programme_code'] ?? ''));
        $formData['programme_name'] = sanitize($_POST['programme_name'] ?? '');
        $formData['description'] = sanitize($_POST['description'] ?? '');
        $formData['duration_years'] = (int)($_POST['duration_years'] ?? 3);
        $formData['status'] = sanitize($_POST['status'] ?? 'active');
        
        // Validation
        if (empty($formData['programme_code'])) {
            $errors[] = 'Programme code is required.';
        } elseif (strlen($formData['programme_code']) > 10) {
            $errors[] = 'Programme code must be 10 characters or less.';
        }
        
        if (empty($formData['programme_name'])) {
            $errors[] = 'Programme name is required.';
        }
        
        if ($formData['duration_years'] < 1 || $formData['duration_years'] > 10) {
            $errors[] = 'Duration must be between 1 and 10 years.';
        }
        
        // Check for duplicate code
        if (empty($errors)) {
            $db = Database::getInstance();
            $existing = $db->fetchOne(
                "SELECT programme_id FROM programmes WHERE programme_code = ?",
                [$formData['programme_code']]
            );
            if ($existing) {
                $errors[] = 'A programme with this code already exists.';
            }
        }
        
        if (empty($errors)) {
            try {
                $programmeModel = new Programme();
                $id = $programmeModel->create($formData);
                
                Auth::logAction('create', 'programmes', $id, "Created programme: {$formData['programme_name']}");
                $_SESSION['success'] = "Programme '{$formData['programme_name']}' created successfully!";
                redirect('/admin/programmes.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create programme. Please try again.';
            }
        }
    }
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
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb">
                        <a href="/admin/dashboard.php" class="breadcrumb-item"><i class="fas fa-home"></i></a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                        <a href="/admin/programmes.php" class="breadcrumb-item">Programmes</a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                        <span class="breadcrumb-item active">Create</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-plus-circle"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Add a new academic programme to the system</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/programmes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Programmes
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-graduation-cap"></i>
                        Programme Information
                    </h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="programme_code">Programme Code</label>
                                <input type="text" id="programme_code" name="programme_code" class="form-input" 
                                       value="<?= htmlspecialchars($formData['programme_code']) ?>" 
                                       placeholder="e.g., NURS, MIDW" maxlength="10" required
                                       style="text-transform: uppercase;">
                                <p class="form-helper">Short code for the programme (max 10 characters)</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="programme_name">Programme Name</label>
                                <input type="text" id="programme_name" name="programme_name" class="form-input" 
                                       value="<?= htmlspecialchars($formData['programme_name']) ?>" 
                                       placeholder="e.g., Nursing, Midwifery" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">Description</label>
                            <textarea id="description" name="description" class="form-input form-textarea" rows="3" 
                                      placeholder="Optional description of the programme"><?= htmlspecialchars($formData['description']) ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required" for="duration_years">Duration (Years)</label>
                                <input type="number" id="duration_years" name="duration_years" class="form-input" 
                                       value="<?= htmlspecialchars($formData['duration_years']) ?>" 
                                       min="1" max="10" required>
                                <p class="form-helper">Programme duration in years (1-10)</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="status">Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create Programme
                            </button>
                            <a href="/admin/programmes.php" class="btn btn-ghost">Cancel</a>
                        </div>
                    </form>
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
            margin-bottom: var(--space-12);
        }

        .breadcrumb-item {
            color: var(--color-text-secondary);
            text-decoration: none;
            font-size: var(--font-size-14);
        }

        .breadcrumb-item:hover {
            color: var(--color-primary);
        }

        .breadcrumb-item.active {
            color: var(--color-text-primary);
        }

        .breadcrumb-separator {
            color: var(--color-text-tertiary);
            font-size: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-20);
        }

        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .error-list {
            margin: 0;
            padding-left: var(--space-16);
        }

        .error-list li {
            margin-bottom: var(--space-4);
        }

        .error-list li:last-child {
            margin-bottom: 0;
        }
    </style>
</body>
</html>
