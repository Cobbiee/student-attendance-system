<?php
/**
 * Delete Semester Handler
 */

require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();

$db = Database::getInstance();
$semesterId = $_GET['id'] ?? null;

if (!$semesterId) {
    $_SESSION['error'] = 'No semester ID provided.';
    redirect('/admin/semesters.php');
}

$semesterData = $db->fetchOne("SELECT * FROM semesters WHERE semester_id = ?", [$semesterId]);
if (!$semesterData) {
    $_SESSION['error'] = 'Semester not found.';
    redirect('/admin/semesters.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Invalid security token.';
        redirect('/admin/semesters.php');
    }
    
    try {
        $hasCourses = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE semester_id = ?", [$semesterId])['count'] > 0;
        
        if ($hasCourses) {
            $_SESSION['error'] = "Cannot delete semester '{$semesterData['semester_name']}' because it has related courses.";
            redirect('/admin/semesters.php');
        }
        
        $db->execute("DELETE FROM semesters WHERE semester_id = ?", [$semesterId]);
        Auth::logAction('delete', 'semesters', $semesterId, "Deleted semester: {$semesterData['semester_name']}");
        $_SESSION['success'] = "Semester '{$semesterData['semester_name']}' has been deleted successfully!";
        redirect('/admin/semesters.php');
    } catch (Exception $e) {
        $_SESSION['error'] = 'Failed to delete semester.';
        redirect('/admin/semesters.php');
    }
}

$courseCount = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE semester_id = ?", [$semesterId])['count'] ?? 0;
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
                        <a href="/admin/semesters.php">Semesters</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Delete</span>
                    </nav>
                    <h1 class="page-title"><i class="fas fa-trash-alt" style="color: var(--color-error);"></i> Delete Semester</h1>
                </div>
            </div>
            <div class="delete-confirmation-container">
                <div class="content-card card-danger-border">
                    <div class="card-header card-header-danger">
                        <span><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</span>
                    </div>
                    <div class="card-body">
                        <div class="year-info-box">
                            <div class="year-icon"><i class="fas fa-calendar-week"></i></div>
                            <div class="year-details">
                                <h3><?= htmlspecialchars($semesterData['semester_name']) ?></h3>
                                <p class="year-code"><?= htmlspecialchars($semesterData['semester_code']) ?></p>
                                <span class="badge badge-<?= $semesterData['status'] === 'active' ? 'success' : 'secondary' ?>"><?= strtoupper($semesterData['status']) ?></span>
                            </div>
                        </div>
                        <?php if ($courseCount > 0): ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div><strong>Cannot Delete:</strong> This semester has <strong><?= $courseCount ?></strong> related course(s). Please delete them first.</div>
                            </div>
                            <div class="form-actions">
                                <a href="/admin/semesters.php" class="btn btn-secondary btn-lg"><i class="fas fa-arrow-left"></i> Back</a>
                            </div>
                        <?php else: ?>
                            <div class="warning-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <div><strong>Warning:</strong> This action is <strong>permanent</strong> and cannot be undone.</div>
                            </div>
                            <form method="POST">
                                <?= csrf_field() ?>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-danger btn-lg"><i class="fas fa-trash"></i> Delete Semester</button>
                                    <a href="/admin/semesters.php" class="btn btn-secondary btn-lg"><i class="fas fa-times"></i> Cancel</a>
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
        .delete-confirmation-container { max-width: 600px; margin: 0 auto; }
        .card-danger-border { border: 2px solid var(--color-error-light); }
        .card-header-danger { background: linear-gradient(135deg, var(--color-error), var(--color-error-dark)); color: white; }
        .year-info-box { display: flex; gap: var(--space-20); padding: var(--space-24); background: var(--color-gray-50); border-radius: var(--radius-lg); margin-bottom: var(--space-24); }
        .year-icon { width: 64px; height: 64px; border-radius: var(--radius-full); background: var(--color-gray-200); display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .year-details h3 { font-size: var(--font-size-18); margin-bottom: var(--space-4); }
        .year-code { font-size: var(--font-size-14); color: var(--color-text-secondary); margin-bottom: var(--space-12); }
        .warning-message { display: flex; gap: var(--space-16); padding: var(--space-20); background: #FEF3C7; border: 1px solid var(--color-warning); border-radius: var(--radius-lg); margin-bottom: var(--space-24); }
        .warning-message > i { font-size: 24px; color: var(--color-warning); }
    </style>
</body>
</html>
