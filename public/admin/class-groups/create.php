<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();
$db = Database::getInstance();
$errors = [];
$formData = ['group_code' => '', 'class_group_name' => '', 'programme_id' => '', 'level_id' => '', 'academic_year_id' => '', 'status' => 'active'];

$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");
$academicYears = $db->fetchAll("SELECT * FROM academic_years WHERE status = 'active' ORDER BY start_date DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $formData = [
            'group_code' => sanitize($_POST['group_code'] ?? ''),
            'class_group_name' => sanitize($_POST['class_group_name'] ?? ''),
            'programme_id' => (int)($_POST['programme_id'] ?? 0),
            'level_id' => (int)($_POST['level_id'] ?? 0),
            'academic_year_id' => (int)($_POST['academic_year_id'] ?? 0),
            'status' => $_POST['status'] ?? 'active'
        ];
        
        if (empty($formData['group_code'])) $errors[] = 'Group code is required.';
        if (empty($formData['class_group_name'])) $errors[] = 'Class group name is required.';
        if ($formData['programme_id'] === 0) $errors[] = 'Programme is required.';
        if ($formData['level_id'] === 0) $errors[] = 'Level is required.';
        if ($formData['academic_year_id'] === 0) $errors[] = 'Academic year is required.';
        
        if (empty($errors)) {
            $existing = $db->fetchOne("SELECT class_group_id FROM class_groups WHERE group_code = ?", [$formData['group_code']]);
            if ($existing) $errors[] = 'This group code already exists.';
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "INSERT INTO class_groups (group_code, class_group_name, programme_id, level_id, academic_year_id, status) VALUES (?, ?, ?, ?, ?, ?)",
                    [$formData['group_code'], $formData['class_group_name'], $formData['programme_id'], $formData['level_id'], $formData['academic_year_id'], $formData['status']]
                );
                Auth::logAction('create', 'class_groups', $db->getConnection()->lastInsertId(), "Created class group: {$formData['class_group_name']}");
                $_SESSION['success'] = "Class group '{$formData['class_group_name']}' has been created successfully!";
                redirect('/admin/class-groups.php');
            } catch (Exception $e) { $errors[] = 'Failed to create class group.'; }
        }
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
                    <nav class="breadcrumb"><a href="/admin/dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><a href="/admin/class-groups.php">Class Groups</a><i class="fas fa-chevron-right"></i><span>Add</span></nav>
                    <h1 class="page-title"><i class="fas fa-plus"></i> Add Class Group</h1>
                </div>
                <div class="page-header-actions"><a href="/admin/class-groups.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a></div>
            </div>
            <?php if (!empty($errors)): ?><div class="alert alert-error"><span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span><div class="alert-content"><strong>Errors:</strong><ul style="margin: 8px 0 0 16px;"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
            <div class="content-card">
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label required">Group Code</label><input type="text" name="group_code" class="form-input" value="<?= htmlspecialchars($formData['group_code']) ?>" placeholder="e.g., NRS-L1-A" required></div>
                            <div class="form-group"><label class="form-label required">Class Group Name</label><input type="text" name="class_group_name" class="form-input" value="<?= htmlspecialchars($formData['class_group_name']) ?>" placeholder="e.g., Nursing Level 100 Group A" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Programme</label>
                                <select name="programme_id" class="form-select" required>
                                    <option value="">-- Select Programme --</option>
                                    <?php foreach ($programmes as $prog): ?>
                                        <option value="<?= $prog['programme_id'] ?>" <?= $formData['programme_id'] == $prog['programme_id'] ? 'selected' : '' ?>><?= htmlspecialchars($prog['programme_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Level</label>
                                <select name="level_id" class="form-select" required>
                                    <option value="">-- Select Level --</option>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['level_id'] ?>" <?= $formData['level_id'] == $level['level_id'] ? 'selected' : '' ?>><?= htmlspecialchars($level['level_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Academic Year</label>
                                <select name="academic_year_id" class="form-select" required>
                                    <option value="">-- Select Academic Year --</option>
                                    <?php foreach ($academicYears as $year): ?>
                                        <option value="<?= $year['academic_year_id'] ?>" <?= $formData['academic_year_id'] == $year['academic_year_id'] ? 'selected' : '' ?>><?= htmlspecialchars($year['year_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Create Class Group</button>
                            <a href="/admin/class-groups.php" class="btn btn-ghost btn-lg"><i class="fas fa-times"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
