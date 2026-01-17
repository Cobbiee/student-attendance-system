<?php
/**
 * Delete Programme
 * Confirmation and deletion page
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$db = Database::getInstance();

// Get programme ID
$programmeId = (int)($_GET['id'] ?? 0);
if (!$programmeId) {
    $_SESSION['error'] = 'Invalid programme ID.';
    redirect('/admin/programmes.php');
}

// Fetch programme
$programme = $db->fetchOne(
    "SELECT * FROM programmes WHERE programme_id = ?",
    [$programmeId]
);

if (!$programme) {
    $_SESSION['error'] = 'Programme not found.';
    redirect('/admin/programmes.php');
}

$pageTitle = 'Delete Programme';
$errors = [];

// Get related data counts
$studentCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM students WHERE programme_id = ?",
    [$programmeId]
)['count'] ?? 0;

$classGroupCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM class_groups WHERE programme_id = ?",
    [$programmeId]
)['count'] ?? 0;

$courseCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM courses WHERE programme_id = ?",
    [$programmeId]
)['count'] ?? 0;

$canDelete = ($studentCount == 0);

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } elseif (!$canDelete) {
        $errors[] = 'Cannot delete programme with enrolled students.';
    } else {
        $confirmName = sanitize($_POST['confirm_name'] ?? '');
        
        if ($confirmName !== $programme['programme_name']) {
            $errors[] = 'Programme name confirmation does not match.';
        }
        
        if (empty($errors)) {
            try {
                // Delete class groups first
                $db->query("DELETE FROM class_groups WHERE programme_id = ?", [$programmeId]);
                
                // Delete courses related to this programme
                $db->query("DELETE FROM courses WHERE programme_id = ?", [$programmeId]);
                
                // Delete the programme
                $db->query("DELETE FROM programmes WHERE programme_id = ?", [$programmeId]);
                
                Auth::logAction('delete', 'programmes', $programmeId, "Deleted programme: {$programme['programme_name']}");
                $_SESSION['success'] = "Programme '{$programme['programme_name']}' has been permanently deleted.";
                redirect('/admin/programmes.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to delete programme. Please try again.';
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
                        <span class="breadcrumb-item active">Delete</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Permanently remove a programme from the system</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/programmes/edit.php?id=<?= $programmeId ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Edit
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

            <div class="delete-container">
                <!-- Programme Info Card -->
                <div class="content-card delete-info-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-graduation-cap"></i>
                            Programme to Delete
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="programme-delete-preview">
                            <div class="programme-badge"><?= htmlspecialchars($programme['programme_code']) ?></div>
                            <h3 class="programme-name"><?= htmlspecialchars($programme['programme_name']) ?></h3>
                            <?php if ($programme['description']): ?>
                                <p class="programme-description"><?= htmlspecialchars($programme['description']) ?></p>
                            <?php endif; ?>
                            <div class="programme-meta">
                                <span><i class="fas fa-clock"></i> <?= $programme['duration_years'] ?> year(s)</span>
                                <span class="status-badge status-<?= $programme['status'] ?>">
                                    <i class="fas fa-circle"></i>
                                    <?= ucfirst($programme['status']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Impact Summary -->
                <div class="content-card impact-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Deletion Impact
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="impact-items">
                            <div class="impact-item <?= $studentCount > 0 ? 'impact-blocked' : 'impact-ok' ?>">
                                <div class="impact-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="impact-info">
                                    <div class="impact-value"><?= number_format($studentCount) ?></div>
                                    <div class="impact-label">Students</div>
                                </div>
                                <div class="impact-status">
                                    <?php if ($studentCount > 0): ?>
                                        <span class="impact-badge impact-badge-error">
                                            <i class="fas fa-lock"></i> Blocking
                                        </span>
                                    <?php else: ?>
                                        <span class="impact-badge impact-badge-success">
                                            <i class="fas fa-check"></i> OK
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="impact-item impact-warning">
                                <div class="impact-icon">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                                <div class="impact-info">
                                    <div class="impact-value"><?= number_format($classGroupCount) ?></div>
                                    <div class="impact-label">Class Groups</div>
                                </div>
                                <div class="impact-status">
                                    <span class="impact-badge impact-badge-warning">
                                        <i class="fas fa-trash"></i> Will be deleted
                                    </span>
                                </div>
                            </div>

                            <div class="impact-item impact-warning">
                                <div class="impact-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div class="impact-info">
                                    <div class="impact-value"><?= number_format($courseCount) ?></div>
                                    <div class="impact-label">Courses</div>
                                </div>
                                <div class="impact-status">
                                    <span class="impact-badge impact-badge-warning">
                                        <i class="fas fa-trash"></i> Will be deleted
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deletion Form or Block Message -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-<?= $canDelete ? 'trash' : 'ban' ?>"></i>
                            <?= $canDelete ? 'Confirm Deletion' : 'Deletion Blocked' ?>
                        </h2>
                    </div>
                    <div class="card-body">
                        <?php if (!$canDelete): ?>
                            <div class="block-message">
                                <div class="block-icon">
                                    <i class="fas fa-ban"></i>
                                </div>
                                <h3>Cannot Delete Programme</h3>
                                <p>This programme has <strong><?= number_format($studentCount) ?> student(s)</strong> enrolled. 
                                   You must reassign or remove all students before deleting the programme.</p>
                                <div class="block-actions">
                                    <a href="/admin/students.php?programme=<?= $programmeId ?>" class="btn btn-primary">
                                        <i class="fas fa-users"></i> View Students
                                    </a>
                                    <a href="/admin/programmes.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Back to Programmes
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="warning-box">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div>
                                    <strong>Warning:</strong> This action cannot be undone. All class groups and courses 
                                    associated with this programme will also be permanently deleted.
                                </div>
                            </div>

                            <form method="POST" action="">
                                <?= csrf_field() ?>
                                
                                <div class="form-group">
                                    <label class="form-label required" for="confirm_name">
                                        Type <strong><?= htmlspecialchars($programme['programme_name']) ?></strong> to confirm:
                                    </label>
                                    <input type="text" id="confirm_name" name="confirm_name" class="form-input" 
                                           placeholder="Enter programme name exactly" required
                                           autocomplete="off">
                                    <p class="form-helper">This confirmation helps prevent accidental deletions.</p>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-danger" id="deleteBtn" disabled>
                                        <i class="fas fa-trash"></i> Delete Programme Permanently
                                    </button>
                                    <a href="/admin/programmes.php" class="btn btn-ghost">Cancel</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        // Enable delete button only when name matches
        const confirmInput = document.getElementById('confirm_name');
        const deleteBtn = document.getElementById('deleteBtn');
        const programmeName = "<?= addslashes($programme['programme_name']) ?>";
        
        confirmInput?.addEventListener('input', function(e) {
            if (e.target.value === programmeName) {
                deleteBtn.disabled = false;
                deleteBtn.classList.remove('btn-disabled');
            } else {
                deleteBtn.disabled = true;
            }
        });
    </script>

    <style>
        .text-danger { color: var(--color-error); }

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

        .breadcrumb-item:hover { color: var(--color-primary); }
        .breadcrumb-item.active { color: var(--color-text-primary); }
        .breadcrumb-separator { color: var(--color-text-tertiary); font-size: 10px; }

        .delete-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-24);
        }

        .delete-container > .content-card:last-child {
            grid-column: 1 / -1;
        }

        @media (max-width: 1024px) { .delete-container { grid-template-columns: 1fr; } }

        .programme-delete-preview {
            text-align: center;
            padding: var(--space-24);
        }

        .programme-badge {
            display: inline-block;
            font-family: 'SF Mono', Monaco, monospace;
            font-size: var(--font-size-16);
            font-weight: var(--font-weight-bold);
            color: var(--color-error);
            background: var(--color-error-light);
            padding: var(--space-8) var(--space-16);
            border-radius: var(--radius-md);
            margin-bottom: var(--space-12);
        }

        .programme-delete-preview .programme-name {
            font-family: var(--font-family-heading);
            font-size: var(--font-size-24);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }

        .programme-delete-preview .programme-description {
            color: var(--color-text-secondary);
            margin-bottom: var(--space-16);
        }

        .programme-meta {
            display: flex;
            justify-content: center;
            gap: var(--space-20);
            color: var(--color-text-secondary);
            font-size: var(--font-size-14);
        }

        .programme-meta i { margin-right: var(--space-6); }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            padding: var(--space-4) var(--space-10);
            border-radius: var(--radius-full);
            font-size: var(--font-size-12);
        }

        .status-badge i { font-size: 6px; }
        .status-active { background: var(--color-success-light); color: var(--color-success-dark); }
        .status-inactive { background: var(--color-warning-light); color: var(--color-warning-dark); }

        .impact-items {
            display: flex;
            flex-direction: column;
            gap: var(--space-12);
        }

        .impact-item {
            display: flex;
            align-items: center;
            gap: var(--space-16);
            padding: var(--space-16);
            border-radius: var(--radius-lg);
            background: var(--color-gray-50);
            border: 1px solid var(--color-border-light);
        }

        .impact-item.impact-blocked {
            background: var(--color-error-light);
            border-color: var(--color-error);
        }

        .impact-item.impact-warning {
            background: var(--color-warning-light);
            border-color: var(--color-warning);
        }

        .impact-item.impact-ok {
            background: var(--color-success-light);
            border-color: var(--color-success);
        }

        .impact-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-md);
            background: white;
            font-size: var(--font-size-18);
            color: var(--color-text-secondary);
        }

        .impact-info { flex: 1; }
        .impact-value { font-size: var(--font-size-18); font-weight: var(--font-weight-semibold); }
        .impact-label { font-size: var(--font-size-13); color: var(--color-text-secondary); }

        .impact-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
            padding: var(--space-6) var(--space-12);
            border-radius: var(--radius-full);
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-medium);
        }

        .impact-badge-error { background: var(--color-error); color: white; }
        .impact-badge-warning { background: var(--color-warning); color: white; }
        .impact-badge-success { background: var(--color-success); color: white; }

        .block-message {
            text-align: center;
            padding: var(--space-32);
        }

        .block-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--space-20);
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--color-error-light);
            color: var(--color-error);
            border-radius: var(--radius-full);
            font-size: 36px;
        }

        .block-message h3 {
            font-size: var(--font-size-20);
            font-weight: var(--font-weight-semibold);
            margin-bottom: var(--space-12);
        }

        .block-message p {
            color: var(--color-text-secondary);
            margin-bottom: var(--space-24);
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .block-actions {
            display: flex;
            gap: var(--space-12);
            justify-content: center;
        }

        .warning-box {
            display: flex;
            align-items: flex-start;
            gap: var(--space-12);
            padding: var(--space-16);
            background: var(--color-warning-light);
            border: 1px solid var(--color-warning);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-24);
            color: var(--color-warning-dark);
        }

        .warning-box i {
            font-size: var(--font-size-20);
            margin-top: 2px;
        }

        .btn-danger {
            background: var(--color-error);
            color: white;
        }

        .btn-danger:hover:not(:disabled) {
            background: var(--color-error-dark);
        }

        .btn-danger:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .error-list {
            margin: 0;
            padding-left: var(--space-16);
        }

        .error-list li { margin-bottom: var(--space-4); }
        .error-list li:last-child { margin-bottom: 0; }
    </style>
</body>
</html>
