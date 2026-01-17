<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();
$db = Database::getInstance();
$errors = [];
$levelId = $_GET['id'] ?? null;
if (!$levelId) { $_SESSION['error'] = 'No level ID provided.'; redirect('/admin/levels.php'); }
$levelData = $db->fetchOne("SELECT * FROM levels WHERE level_id = ?", [$levelId]);
if (!$levelData) { $_SESSION['error'] = 'Level not found.'; redirect('/admin/levels.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $levelCode = sanitize($_POST['level_code'] ?? '');
        $levelName = sanitize($_POST['level_name'] ?? '');
        $levelOrder = (int)($_POST['level_order'] ?? 0);
        
        if (empty($levelCode)) $errors[] = 'Level code is required.';
        if (empty($levelName)) $errors[] = 'Level name is required.';
        if ($levelOrder <= 0) $errors[] = 'Level order must be greater than 0.';
        
        if (empty($errors) && $levelCode !== $levelData['level_code']) {
            $existing = $db->fetchOne("SELECT level_id FROM levels WHERE level_code = ? AND level_id != ?", [$levelCode, $levelId]);
            if ($existing) $errors[] = 'This level code already exists.';
        }
        
        if (empty($errors)) {
            try {
                $db->execute("UPDATE levels SET level_code = ?, level_name = ?, level_order = ? WHERE level_id = ?", [$levelCode, $levelName, $levelOrder, $levelId]);
                Auth::logAction('update', 'levels', $levelId, "Updated level: $levelName");
                $_SESSION['success'] = "Level '$levelName' has been updated successfully!";
                redirect('/admin/levels.php');
            } catch (Exception $e) { $errors[] = 'Failed to update level.'; }
        }
        $levelData = ['level_code' => $levelCode, 'level_name' => $levelName, 'level_order' => $levelOrder];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include __DIR__ . '/../../../app/views/components/head.php'; ?></head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb"><a href="/admin/dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><a href="/admin/levels.php">Levels</a><i class="fas fa-chevron-right"></i><span>Edit</span></nav>
                    <h1 class="page-title"><i class="fas fa-edit"></i> Edit Level</h1>
                </div>
                <div class="page-header-actions"><a href="/admin/levels.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a></div>
            </div>
            <?php if (!empty($errors)): ?><div class="alert alert-error"><span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span><div class="alert-content"><strong>Errors:</strong><ul style="margin: 8px 0 0 16px;"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
            <div class="content-card">
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label required">Level Code</label><input type="text" name="level_code" class="form-input" value="<?= htmlspecialchars($levelData['level_code']) ?>" required></div>
                            <div class="form-group"><label class="form-label required">Level Order</label><input type="number" name="level_order" class="form-input" value="<?= $levelData['level_order'] ?>" min="1" required></div>
                        </div>
                        <div class="form-group"><label class="form-label required">Level Name</label><input type="text" name="level_name" class="form-input" value="<?= htmlspecialchars($levelData['level_name']) ?>" required></div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Changes</button>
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
<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();
$db = Database::getInstance();
$errors = [];
$levelId = $_GET['id'] ?? null;
if (!$levelId) { $_SESSION['error'] = 'No level ID provided.'; redirect('/admin/levels.php'); }
$levelData = $db->fetchOne("SELECT * FROM levels WHERE level_id = ?", [$levelId]);
if (!$levelData) { $_SESSION['error'] = 'Level not found.'; redirect('/admin/levels.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $levelCode = sanitize($_POST['level_code'] ?? '');
        $levelName = sanitize($_POST['level_name'] ?? '');
        $levelOrder = (int)($_POST['level_order'] ?? 0);
        
        if (empty($levelCode)) $errors[] = 'Level code is required.';
        if (empty($levelName)) $errors[] = 'Level name is required.';
        if ($levelOrder <= 0) $errors[] = 'Level order must be greater than 0.';
        
        if (empty($errors) && $levelCode !== $levelData['level_code']) {
            $existing = $db->fetchOne("SELECT level_id FROM levels WHERE level_code = ? AND level_id != ?", [$levelCode, $levelId]);
            if ($existing) $errors[] = 'This level code already exists.';
        }
        
        if (empty($errors)) {
            try {
                $db->execute("UPDATE levels SET level_code = ?, level_name = ?, level_order = ? WHERE level_id = ?", [$levelCode, $levelName, $levelOrder, $levelId]);
                Auth::logAction('update', 'levels', $levelId, "Updated level: $levelName");
                $_SESSION['success'] = "Level '$levelName' has been updated successfully!";
                redirect('/admin/levels.php');
            } catch (Exception $e) { $errors[] = 'Failed to update level.'; }
        }
        $levelData = ['level_code' => $levelCode, 'level_name' => $levelName, 'level_order' => $levelOrder];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include __DIR__ . '/../../../app/views/components/head.php'; ?></head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../../app/views/components/admin-sidebar.php'; ?>
        <?php include __DIR__ . '/../../../app/views/components/top-navbar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <div class="page-header-content">
                    <nav class="breadcrumb"><a href="/admin/dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><a href="/admin/levels.php">Levels</a><i class="fas fa-chevron-right"></i><span>Edit</span></nav>
                    <h1 class="page-title"><i class="fas fa-edit"></i> Edit Level</h1>
                </div>
                <div class="page-header-actions"><a href="/admin/levels.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a></div>
            </div>
            <?php if (!empty($errors)): ?><div class="alert alert-error"><span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span><div class="alert-content"><strong>Errors:</strong><ul style="margin: 8px 0 0 16px;"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
            <div class="content-card">
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label required">Level Code</label><input type="text" name="level_code" class="form-input" value="<?= htmlspecialchars($levelData['level_code']) ?>" required></div>
                            <div class="form-group"><label class="form-label required">Level Order</label><input type="number" name="level_order" class="form-input" value="<?= $levelData['level_order'] ?>" min="1" required></div>
                        </div>
                        <div class="form-group"><label class="form-label required">Level Name</label><input type="text" name="level_name" class="form-input" value="<?= htmlspecialchars($levelData['level_name']) ?>" required></div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Changes</button>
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
