<?php
/**
 * Edit Semester
 */

require_once __DIR__ . '/../../../app/bootstrap.php';
Auth::requireAdmin();

$db = Database::getInstance();
$errors = [];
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

$academicYears = $db->fetchAll("SELECT * FROM academic_years WHERE status = 'active' ORDER BY start_date DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $academicYearId = (int)($_POST['academic_year_id'] ?? 0);
        $semesterCode = sanitize($_POST['semester_code'] ?? '');
        $semesterName = sanitize($_POST['semester_name'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $isCurrent = isset($_POST['is_current']);
        $status = $_POST['status'] ?? 'active';
        
        if ($academicYearId === 0) $errors[] = 'Academic year is required.';
        if (empty($semesterCode)) $errors[] = 'Semester code is required.';
        if (empty($semesterName)) $errors[] = 'Semester name is required.';
        if (empty($startDate)) $errors[] = 'Start date is required.';
        if (empty($endDate)) $errors[] = 'End date is required.';
        if ($startDate && $endDate && $startDate >= $endDate) $errors[] = 'End date must be after start date.';
        
        if (empty($errors) && $semesterCode !== $semesterData['semester_code']) {
            $existing = $db->fetchOne("SELECT semester_id FROM semesters WHERE semester_code = ? AND semester_id != ?", [$semesterCode, $semesterId]);
            if ($existing) $errors[] = 'This semester code already exists.';
        }
        
        if (empty($errors) && $isCurrent) {
            $db->execute("UPDATE semesters SET is_current = FALSE WHERE is_current = TRUE AND semester_id != ?", [$semesterId]);
        }
        
        if (empty($errors)) {
            try {
                $db->execute(
                    "UPDATE semesters SET academic_year_id = ?, semester_code = ?, semester_name = ?, start_date = ?, end_date = ?, is_current = ?, status = ? WHERE semester_id = ?",
                    [$academicYearId, $semesterCode, $semesterName, $startDate, $endDate, $isCurrent, $status, $semesterId]
                );
                Auth::logAction('update', 'semesters', $semesterId, "Updated semester: $semesterName");
                $_SESSION['success'] = "Semester '$semesterName' has been updated successfully!";
                redirect('/admin/semesters.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update semester.';
            }
        }
        
        $semesterData = ['academic_year_id' => $academicYearId, 'semester_code' => $semesterCode, 'semester_name' => $semesterName, 'start_date' => $startDate, 'end_date' => $endDate, 'is_current' => $isCurrent, 'status' => $status];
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
                        <a href="/admin/semesters.php">Semesters</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Edit</span>
                    </nav>
                    <h1 class="page-title"><i class="fas fa-edit"></i> Edit Semester</h1>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/semesters.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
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
                                <label class="form-label required" for="academic_year_id">Academic Year</label>
                                <select id="academic_year_id" name="academic_year_id" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    <?php foreach ($academicYears as $year): ?>
                                        <option value="<?= $year['academic_year_id'] ?>" <?= $semesterData['academic_year_id'] == $year['academic_year_id'] ? 'selected' : '' ?>><?= htmlspecialchars($year['year_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">Semester Code</label>
                                <input type="text" name="semester_code" class="form-input" value="<?= htmlspecialchars($semesterData['semester_code']) ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Semester Name</label>
                            <input type="text" name="semester_name" class="form-input" value="<?= htmlspecialchars($semesterData['semester_name']) ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Start Date</label>
                                <input type="date" name="start_date" class="form-input" value="<?= htmlspecialchars($semesterData['start_date']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label required">End Date</label>
                                <input type="date" name="end_date" class="form-input" value="<?= htmlspecialchars($semesterData['end_date']) ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?= $semesterData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="completed" <?= $semesterData['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="archived" <?= $semesterData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Current Semester</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_current" <?= $semesterData['is_current'] ? 'checked' : '' ?>>
                                    <span class="checkbox-custom"></span>
                                    <span class="checkbox-text">Set as current</span>
                                </label>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Changes</button>
                            <a href="/admin/semesters.php" class="btn btn-ghost btn-lg"><i class="fas fa-times"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
</body>
</html>
