<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();
$db = Database::getInstance();
$levelId = $_GET['id'] ?? null;
if (!$levelId) { $_SESSION['error'] = 'No level ID provided.'; redirect('/admin/levels.php'); }
$levelData = $db->fetchOne("SELECT * FROM levels WHERE level_id = ?", [$levelId]);
if (!$levelData) { $_SESSION['error'] = 'Level not found.'; redirect('/admin/levels.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) { $_SESSION['error'] = 'Invalid security token.'; redirect('/admin/levels.php'); }
    try {
        $hasStudents = $db->fetchOne("SELECT COUNT(*) as count FROM students WHERE level_id = ?", [$levelId])['count'] > 0;
        $hasCourses = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE level_id = ?", [$levelId])['count'] > 0;
        if ($hasStudents || $hasCourses) {
            $_SESSION['error'] = "Cannot delete level '{$levelData['level_name']}' because it has related records.";
            redirect('/admin/levels.php');
        }
        $db->execute("DELETE FROM levels WHERE level_id = ?", [$levelId]);
        Auth::logAction('delete', 'levels', $levelId, "Deleted level: {$levelData['level_name']}");
        $_SESSION['success'] = "Level '{$levelData['level_name']}' has been deleted successfully!";
        redirect('/admin/levels.php');
    } catch (Exception $e) { $_SESSION['error'] = 'Failed to delete level.'; redirect('/admin/levels.php'); }
}
$studentCount = $db->fetchOne("SELECT COUNT(*) as count FROM students WHERE level_id = ?", [$levelId])['count'] ?? 0;
$courseCount = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE level_id = ?", [$levelId])['count'] ?? 0;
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
                    <nav class="breadcrumb"><a href="/admin/dashboard.php">Dashboard</a><i class="fas fa-chevron-right"></i><a href="/admin/levels.php">Levels</a><i class="fas fa-chevron-right"></i><span>Delete</span></nav>
                    <h1 class="page-title"><i class="fas fa-trash-alt" style="color: var(--color-error);"></i> Delete Level</h1>
                </div>
            </div>
            <div class="delete-confirmation-container">
                <div class="content-card card-danger-border">
                    <div class="card-header card-header-danger"><span><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</span></div>
                    <div class="card-body">
                        <div class="year-info-box">
                            <div class="year-icon"><i class="fas fa-layer-group"></i></div>
                            <div class="year-details"><h3><?= htmlspecialchars($levelData['level_name']) ?></h3><p class="year-code"><?= htmlspecialchars($levelData['level_code']) ?></p></div>
                        </div>
                        <?php if ($studentCount > 0 || $courseCount > 0): ?>
                            <div class="warning-message"><i class="fas fa-exclamation-circle"></i><div><strong>Cannot Delete:</strong> This level has <strong><?= $studentCount ?></strong> student(s) and <strong><?= $courseCount ?></strong> course(s). Delete them first.</div></div>
                            <div class="form-actions"><a href="/admin/levels.php" class="btn btn-secondary btn-lg"><i class="fas fa-arrow-left"></i> Back</a></div>
                        <?php else: ?>
                            <div class="warning-message"><i class="fas fa-exclamation-circle"></i><div><strong>Warning:</strong> This action is <strong>permanent</strong> and cannot be undone.</div></div>
                            <form method="POST"><?= csrf_field() ?><div class="form-actions"><button type="submit" class="btn btn-danger btn-lg"><i class="fas fa-trash"></i> Delete Level</button><a href="/admin/levels.php" class="btn btn-secondary btn-lg"><i class="fas fa-times"></i> Cancel</a></div></form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <style>.delete-confirmation-container{max-width:600px;margin:0 auto}.card-danger-border{border:2px solid var(--color-error-light)}.card-header-danger{background:linear-gradient(135deg,var(--color-error),var(--color-error-dark));color:white}.year-info-box{display:flex;gap:var(--space-20);padding:var(--space-24);background:var(--color-gray-50);border-radius:var(--radius-lg);margin-bottom:var(--space-24)}.year-icon{width:64px;height:64px;border-radius:var(--radius-full);background:var(--color-gray-200);display:flex;align-items:center;justify-content:center;font-size:24px}.year-details h3{font-size:var(--font-size-18);margin-bottom:var(--space-4)}.year-code{font-size:var(--font-size-14);color:var(--color-text-secondary);margin-bottom:var(--space-12)}.warning-message{display:flex;gap:var(--space-16);padding:var(--space-20);background:#FEF3C7;border:1px solid var(--color-warning);border-radius:var(--radius-lg);margin-bottom:var(--space-24)}.warning-message>i{font-size:24px;color:var(--color-warning)}</style>
</body>
</html>
