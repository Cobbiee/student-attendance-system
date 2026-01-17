<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();
$db = Database::getInstance();
$errors = [];
$groupId = $_GET['id'] ?? null;
if (!$groupId) { $_SESSION['error'] = 'No class group ID provided.'; redirect('/admin/class-groups.php'); }
$groupData = $db->fetchOne("SELECT * FROM class_groups WHERE class_group_id = ?", [$groupId]);
if (!$groupData) { $_SESSION['error'] = 'Class group not found.'; redirect('/admin/class-groups.php'); }

$programmes = $db->fetchAll("SELECT * FROM programmes WHERE status = 'active' ORDER BY programme_name");
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");
$academicYears = $db->fetchAll("SELECT * FROM academic_years WHERE status = 'active' ORDER BY start_date DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $groupCode = sanitize($_POST['group_code'] ?? '');
        $classGroupName = sanitize($_POST['class_group_name'] ?? '');
        $programmeId = (int)($_POST['programme_id'] ?? 0);
        $levelId = (int)($_POST['level_id'] ?? 0);
        $academicYearId = (int)($_POST['academic_year_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        
        if (empty($groupCode)) $errors[] = 'Group code is required.';
        if (empty($classGroupName)) $errors[] = 'Class group name is required.';
        if ($programmeId === 0) $errors[] = 'Programme is required.';
        if ($levelId === 0) $errors[] = 'Level is required.';
        if ($academicYearId === 0) $errors[] = 'Academic year is required.';
        
        if (empty($errors) && $groupCode !== $groupData['group_code']) {
            $existing = $db->fetchOne("SELECT class_group_id FROM class_groups WHERE group_code = ? AND class_group_id != ?", [$groupCode, $groupId]);
            if ($existing) $errors[] = 'This group code already exists.';
        }
        
        if (empty($errors)) {
            try {
                $db->execute("UPDATE class_groups SET group_code = ?, class_group_name = ?, programme_id = ?, level_id = ?, academic_year_id = ?, status = ? WHERE class_group_id = ?",
                    [$groupCode, $classGroupName, $programmeId, $levelId, $academicYearId, $status, $groupId]);
                Auth::logAction('update', 'class_groups', $groupId, "Updated class group: $classGroupName");
                $_SESSION['success'] = "Class group '$classGroupName' has been updated successfully!";
                redirect('/admin/class-groups.php');
            } catch (Exception $e) { $errors[] = 'Failed to update class group.'; }
        }
        $groupData = ['group_code' => $groupCode, 'class_group_name' => $classGroupName, 'programme_id' => $programmeId, 'level_id' => $levelId, 'academic_year_id' => $academicYearId, 'status' => $status];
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
                    <nav class="breadcrumb"><a href="/admin/dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><a href="/admin/class-groups.php">Class Groups</a><i class="fas fa-chevron-right"></i><span>Edit</span></nav>
                    <h1 class="page-title"><i class="fas fa-edit"></i> Edit Class Group</h1>
                </div>
                <div class="page-header-actions"><a href="/admin/class-groups.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a></div>
            </div>
            <?php if (!empty($errors)): ?><div class="alert alert-error"><span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span><div class="alert-content"><strong>Errors:</strong><ul style="margin: 8px 0 0 16px;"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
            <div class="content-card">
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label required">Group Code</label><input type="text" name="group_code" class="form-input" value="<?= htmlspecialchars($groupData['group_code']) ?>" required></div>
                            <div class="form-group"><label class="form-label required">Class Group Name</label><input type="text" name="class_group_name" class="form-input" value="<?= htmlspecialchars($groupData['class_group_name']) ?>" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Programme</label>
                                <select name="programme_id" class="form-select" required>
                                    <?php foreach ($programmes as $prog): ?>
                                        <option value="<?= $prog['programme_id'] ?>" <?= $groupData['programme_id'] == $prog['programme_id'] ? 'selected' : '' ?>><?= htmlspecialchars($prog['programme_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Level</label>
                                <select name="level_id" class="form-select" required>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['level_id'] ?>" <?= $groupData['level_id'] == $level['level_id'] ? 'selected' : '' ?>><?= htmlspecialchars($level['level_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Academic Year</label>
                                <select name="academic_year_id" class="form-select" required>
                                    <?php foreach ($academicYears as $year): ?>
                                        <option value="<?= $year['academic_year_id'] ?>" <?= $groupData['academic_year_id'] == $year['academic_year_id'] ? 'selected' : '' ?>><?= htmlspecialchars($year['year_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?= $groupData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $groupData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Changes</button>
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
