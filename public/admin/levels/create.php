<?php
/**
 * Create Level
 */

require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();

$db = Database::getInstance();
$errors = [];
$formData = ['level_code' => '', 'level_name' => '', 'level_order' => ''];

// Get next order number
$maxOrder = $db->fetchOne("SELECT MAX(level_order) as max_order FROM levels")['max_order'] ?? 0;
$formData['level_order'] = $maxOrder + 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData['level_code'] = sanitize($_POST['level_code'] ?? '');
        $formData['level_name'] = sanitize($_POST['level_name'] ?? '');
        $formData['level_order'] = (int)($_POST['level_order'] ?? 0);
        
        if (empty($formData['level_code'])) $errors[] = 'Level code is required.';
        if (empty($formData['level_name'])) $errors[] = 'Level name is required.';
        if ($formData['level_order'] <= 0) $errors[] = 'Level order must be greater than 0.';
        
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT level_id FROM levels WHERE level_code = ?", [$formData['level_code']]);
            if ($existing) $errors[] = 'This level code already exists.';
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "INSERT INTO levels (level_code, level_name, level_order) VALUES (?, ?, ?)",
                    [$formData['level_code'], $formData['level_name'], $formData['level_order']]
                );
                Auth::logAction('create', 'levels', $db->getConnection()->lastInsertId(), "Created level: {$formData['level_name']}");
                $_SESSION['success'] = "Level '{$formData['level_name']}' has been created successfully!";
                redirect('/admin/levels.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create level.';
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
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb">
                        <a href="/admin/dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/admin/levels.php">Levels</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Add</span>
                    </nav>
                    <h1 class="page-title"><i class="fas fa-plus"></i> Add Level</h1>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/levels.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                </div>
            </div>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content"><strong>Errors:</strong><ul style="margin: 8px 0 0 16px;"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div>
                </div>
            <?php endif; ?>
            <div class="content-card">
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Level Code</label>
                                <input type="text" name="level_code" class="form-input" value="<?= htmlspecialchars($formData['level_code']) ?>" placeholder="e.g., L100" required>
                                <p class="form-helper">Unique identifier (e.g., L100, L200)</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Level Order</label>
                                <input type="number" name="level_order" class="form-input" value="<?= $formData['level_order'] ?>" min="1" required>
                                <p class="form-helper">Display order (lower numbers appear first)</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Level Name</label>
                            <input type="text" name="level_name" class="form-input" value="<?= htmlspecialchars($formData['level_name']) ?>" placeholder="e.g., Level 100" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Create Level</button>
                            <a href="/admin/levels.php" class="btn btn-ghost btn-lg"><i class="fas fa-times"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
