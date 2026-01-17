<?php
/**
 * Edit Programme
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

$pageTitle = 'Edit Programme';
$errors = [];

// Get related data
$studentCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM students WHERE programme_id = ?",
    [$programmeId]
)['count'] ?? 0;

$classGroups = $db->fetchAll(
    "SELECT cg.*, l.level_name, ay.year_name 
     FROM class_groups cg
     LEFT JOIN levels l ON cg.level_id = l.level_id
     LEFT JOIN academic_years ay ON cg.academic_year_id = ay.academic_year_id
     WHERE cg.programme_id = ?
     ORDER BY l.level_order, cg.class_group_name",
    [$programmeId]
);

$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order");

// Get academic years
$academicYears = $db->fetchAll("SELECT * FROM academic_years ORDER BY is_current DESC, start_date DESC");
$currentAcademicYear = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE is_current = TRUE LIMIT 1");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? 'update_programme';
        
        if ($action === 'update_programme') {
            // Update programme details
            $programmeCode = strtoupper(sanitize($_POST['programme_code'] ?? ''));
            $programmeName = sanitize($_POST['programme_name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $durationYears = (int)($_POST['duration_years'] ?? 3);
            $status = sanitize($_POST['status'] ?? 'active');
            
            // Validation
            if (empty($programmeCode)) {
                $errors[] = 'Programme code is required.';
            } elseif (strlen($programmeCode) > 10) {
                $errors[] = 'Programme code must be 10 characters or less.';
            }
            
            if (empty($programmeName)) {
                $errors[] = 'Programme name is required.';
            }
            
            if ($durationYears < 1 || $durationYears > 10) {
                $errors[] = 'Duration must be between 1 and 10 years.';
            }
            
            // Check for duplicate code (excluding current)
            if (empty($errors)) {
                $existing = $db->fetchOne(
                    "SELECT programme_id FROM programmes WHERE programme_code = ? AND programme_id != ?",
                    [$programmeCode, $programmeId]
                );
                if ($existing) {
                    $errors[] = 'Another programme with this code already exists.';
                }
            }
            
            if (empty($errors)) {
                try {
                    $programmeModel = new Programme();
                    $programmeModel->update($programmeId, [
                        'programme_code' => $programmeCode,
                        'programme_name' => $programmeName,
                        'description' => $description,
                        'duration_years' => $durationYears,
                        'status' => $status
                    ]);
                    
                    Auth::logAction('update', 'programmes', $programmeId, "Updated programme: $programmeName");
                    $_SESSION['success'] = "Programme '$programmeName' updated successfully!";
                    redirect('/admin/programmes.php');
                } catch (Exception $e) {
                    $errors[] = 'Failed to update programme. Please try again.';
                }
            }
            
            // Update local data for form display
            $programme['programme_code'] = $programmeCode;
            $programme['programme_name'] = $programmeName;
            $programme['description'] = $description;
            $programme['duration_years'] = $durationYears;
            $programme['status'] = $status;
            
        } elseif ($action === 'add_class_group') {
            // Add new class group
            $groupCode = strtoupper(trim(sanitize($_POST['group_code'] ?? '')));
            $classGroupName = sanitize($_POST['class_group_name'] ?? '');
            $levelId = (int)($_POST['level_id'] ?? 0);
            $academicYearId = (int)($_POST['academic_year_id'] ?? 0);
            
            // Validate required fields only
            if (empty($classGroupName)) {
                $errors[] = 'Class group name is required.';
            }
            if (!$levelId) {
                $errors[] = 'Level is required.';
            }
            if (!$academicYearId) {
                $errors[] = 'Academic year is required. Please select an existing academic year or create a new one.';
            }
            
            // Validate group code length if provided
            if (!empty($groupCode) && strlen($groupCode) > 50) {
                $errors[] = 'Group code must be 50 characters or less.';
            }
            
            // Auto-generate group code if not provided
            if (empty($groupCode) && empty($errors)) {
                // Get level code for auto-generation
                $levelInfo = $db->fetchOne("SELECT level_code FROM levels WHERE level_id = ?", [$levelId]);
                $levelNum = '';
                if ($levelInfo) {
                    preg_match('/\d+/', $levelInfo['level_code'], $matches);
                    $levelNum = $matches[0] ?? $levelId;
                }
                
                // Generate unique code: PROG_CODE + LEVEL + random suffix
                $baseCode = substr($programme['programme_code'], 0, 3) . $levelNum;
                $suffix = strtoupper(substr(uniqid(), -4));
                $groupCode = $baseCode . '-' . $suffix;
                
                // Ensure uniqueness
                $attempts = 0;
                while ($attempts < 10) {
                    $existingCode = $db->fetchOne(
                        "SELECT class_group_id FROM class_groups WHERE group_code = ?",
                        [$groupCode]
                    );
                    if (!$existingCode) break;
                    $suffix = strtoupper(substr(uniqid(), -4));
                    $groupCode = $baseCode . '-' . $suffix;
                    $attempts++;
                }
            }
            
            // Check for duplicate group code if user provided one
            if (!empty($groupCode) && empty($errors)) {
                $existingCode = $db->fetchOne(
                    "SELECT class_group_id FROM class_groups WHERE group_code = ?",
                    [$groupCode]
                );
                if ($existingCode) {
                    $errors[] = 'A class group with this code already exists. Please use a different code or leave blank for auto-generation.';
                }
            }
            
            if (empty($errors)) {
                try {
                    $db->query(
                        "INSERT INTO class_groups (group_code, class_group_name, programme_id, level_id, academic_year_id, status) VALUES (?, ?, ?, ?, ?, 'active')",
                        [$groupCode, $classGroupName, $programmeId, $levelId, $academicYearId]
                    );
                    
                    Auth::logAction('create', 'class_groups', null, "Added class group '$classGroupName' ($groupCode) to programme");
                    $_SESSION['success'] = "Class group '$classGroupName' (Code: $groupCode) added successfully!";
                    redirect("/admin/programmes/edit.php?id=$programmeId");
                } catch (Exception $e) {
                    $errors[] = 'Failed to add class group. Please try again.';
                }
            }
        } elseif ($action === 'add_academic_year') {
            // Add new academic year
            $yearCode = strtoupper(trim(sanitize($_POST['year_code'] ?? '')));
            $yearName = sanitize($_POST['year_name'] ?? '');
            $startDate = sanitize($_POST['start_date'] ?? '');
            $endDate = sanitize($_POST['end_date'] ?? '');
            $isCurrent = isset($_POST['is_current']) ? true : false;
            
            // Validation
            if (empty($yearCode)) {
                $errors[] = 'Year code is required (e.g., 2025-2026).';
            }
            if (empty($yearName)) {
                $errors[] = 'Year name is required.';
            }
            if (empty($startDate)) {
                $errors[] = 'Start date is required.';
            }
            if (empty($endDate)) {
                $errors[] = 'End date is required.';
            }
            if ($startDate && $endDate && strtotime($startDate) >= strtotime($endDate)) {
                $errors[] = 'End date must be after start date.';
            }
            
            // Check for duplicate year code
            if (empty($errors)) {
                $existingYear = $db->fetchOne(
                    "SELECT academic_year_id FROM academic_years WHERE year_code = ?",
                    [$yearCode]
                );
                if ($existingYear) {
                    $errors[] = 'An academic year with this code already exists.';
                }
            }
            
            if (empty($errors)) {
                try {
                    // If setting as current, unset all others first
                    if ($isCurrent) {
                        $db->query("UPDATE academic_years SET is_current = FALSE");
                    }
                    
                    $db->query(
                        "INSERT INTO academic_years (year_code, year_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, 'active')",
                        [$yearCode, $yearName, $startDate, $endDate, $isCurrent]
                    );
                    
                    Auth::logAction('create', 'academic_years', null, "Created academic year: $yearName");
                    $_SESSION['success'] = "Academic year '$yearName' created successfully! You can now select it when creating class groups.";
                    redirect("/admin/programmes/edit.php?id=$programmeId");
                } catch (Exception $e) {
                    $errors[] = 'Failed to create academic year. Please try again.';
                }
            }
        } elseif ($action === 'delete_class_group') {
            $classGroupId = (int)($_POST['class_group_id'] ?? 0);
            
            // Check if class group has students
            $studentCheck = $db->fetchOne(
                "SELECT COUNT(*) as count FROM students WHERE class_group_id = ?",
                [$classGroupId]
            );
            
            if ($studentCheck['count'] > 0) {
                $errors[] = "Cannot delete class group - {$studentCheck['count']} students are assigned to it.";
            } else {
                try {
                    $db->query("DELETE FROM class_groups WHERE class_group_id = ?", [$classGroupId]);
                    Auth::logAction('delete', 'class_groups', $classGroupId, "Deleted class group");
                    $_SESSION['success'] = "Class group deleted successfully!";
                    redirect("/admin/programmes/edit.php?id=$programmeId");
                } catch (Exception $e) {
                    $errors[] = 'Failed to delete class group.';
                }
            }
        }
    }
}

$successMessage = success();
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
                        <a href="/admin/dashboard.php" class="breadcrumb-item"><i class="fas fa-home"></i></a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                        <a href="/admin/programmes.php" class="breadcrumb-item">Programmes</a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                        <span class="breadcrumb-item active">Edit</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Update programme details and manage class groups</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/programmes/delete.php?id=<?= $programmeId ?>" class="btn btn-ghost action-delete-btn">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                    <a href="/admin/programmes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="stats-row">
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= htmlspecialchars($programme['programme_code']) ?></div>
                        <div class="stat-card-label">Programme Code</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= number_format($studentCount) ?></div>
                        <div class="stat-card-label">Students Enrolled</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= count($classGroups) ?></div>
                        <div class="stat-card-label">Class Groups</div>
                    </div>
                </div>
                <div class="stat-card stat-card-compact">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-card-info">
                        <div class="stat-card-value"><?= $programme['duration_years'] ?> Years</div>
                        <div class="stat-card-label">Duration</div>
                    </div>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($successMessage) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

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

            <div class="edit-grid">
                <!-- Programme Details -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-building"></i>
                            Programme Details
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_programme">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required" for="programme_code">Programme Code</label>
                                    <input type="text" id="programme_code" name="programme_code" class="form-input" 
                                           value="<?= htmlspecialchars($programme['programme_code']) ?>" 
                                           placeholder="e.g., NURS" maxlength="10" required
                                           style="text-transform: uppercase;">
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="programme_name">Programme Name</label>
                                    <input type="text" id="programme_name" name="programme_name" class="form-input" 
                                           value="<?= htmlspecialchars($programme['programme_name']) ?>" 
                                           placeholder="e.g., Nursing" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="description">Description</label>
                                <textarea id="description" name="description" class="form-input form-textarea" rows="3"><?= htmlspecialchars($programme['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required" for="duration_years">Duration (Years)</label>
                                    <input type="number" id="duration_years" name="duration_years" class="form-input" 
                                           value="<?= htmlspecialchars($programme['duration_years']) ?>" 
                                           min="1" max="10" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="status">Status</label>
                                    <select id="status" name="status" class="form-select">
                                        <option value="active" <?= $programme['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $programme['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Class Groups -->
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-layer-group"></i>
                            Class Groups
                        </h2>
                        <button type="button" class="btn btn-primary btn-sm" onclick="toggleAddClassForm()">
                            <i class="fas fa-plus"></i> Add Class
                        </button>
                    </div>
                    <div class="card-body">
                        <!-- Add Class Group Form -->
                        <div id="addClassForm" class="add-class-form" style="display: none;">
                            <form method="POST" action="">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_class_group">
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="group_code">Group Code <span class="optional-label">(Optional)</span></label>
                                        <input type="text" id="group_code" name="group_code" class="form-input" 
                                               placeholder="Leave blank to auto-generate" maxlength="50"
                                               style="text-transform: uppercase;">
                                        <p class="form-helper">Optional. A unique code will be auto-generated if left blank.</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="class_group_name">Class Name</label>
                                        <input type="text" id="class_group_name" name="class_group_name" class="form-input" 
                                               placeholder="e.g., Nursing Level 100 - Group A" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="level_id">Level</label>
                                        <select id="level_id" name="level_id" class="form-select" required>
                                            <option value="">Select Level</option>
                                            <?php foreach ($levels as $level): ?>
                                                <option value="<?= $level['level_id'] ?>"><?= htmlspecialchars($level['level_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="academic_year_id">
                                            Academic Year
                                            <button type="button" class="btn-link-small" onclick="toggleAcademicYearForm()">
                                                <i class="fas fa-plus-circle"></i> New
                                            </button>
                                        </label>
                                        <select id="academic_year_id" name="academic_year_id" class="form-select" required>
                                            <option value="">Select Academic Year</option>
                                            <?php if (empty($academicYears)): ?>
                                                <option value="" disabled>No academic years available - create one first</option>
                                            <?php else: ?>
                                                <?php foreach ($academicYears as $year): ?>
                                                    <option value="<?= $year['academic_year_id'] ?>" 
                                                            <?= ($currentAcademicYear && $currentAcademicYear['academic_year_id'] == $year['academic_year_id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($year['year_name']) ?>
                                                        <?= $year['is_current'] ? ' (Current)' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <?php if (empty($academicYears)): ?>
                                            <p class="form-helper form-helper-warning">
                                                <i class="fas fa-exclamation-triangle"></i> 
                                                No academic years exist. Please create one first.
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus"></i> Add Class Group
                                    </button>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAddClassForm()">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Add Academic Year Form (Modal-like) -->
                        <div id="addAcademicYearForm" class="add-year-form" style="display: none;">
                            <form method="POST" action="">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_academic_year">
                                
                                <div class="add-year-header">
                                    <h4><i class="fas fa-calendar-plus"></i> Create New Academic Year</h4>
                                    <button type="button" class="btn-close" onclick="toggleAcademicYearForm()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="year_code">Year Code</label>
                                        <input type="text" id="year_code" name="year_code" class="form-input" 
                                               placeholder="e.g., 2025-2026" maxlength="50" required
                                               style="text-transform: uppercase;">
                                        <p class="form-helper">Unique identifier for the academic year</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="year_name">Year Name</label>
                                        <input type="text" id="year_name" name="year_name" class="form-input" 
                                               placeholder="e.g., Academic Year 2025/2026" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="start_date">Start Date</label>
                                        <input type="date" id="start_date" name="start_date" class="form-input" required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="end_date">End Date</label>
                                        <input type="date" id="end_date" name="end_date" class="form-input" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-checkbox">
                                        <input type="checkbox" name="is_current" value="1">
                                        <span class="checkbox-mark"></span>
                                        <span class="checkbox-label">Set as current academic year</span>
                                    </label>
                                    <p class="form-helper">If checked, this will become the active academic year and any existing current year will be unset.</p>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-calendar-plus"></i> Create Academic Year
                                    </button>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAcademicYearForm()">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Class Groups List -->
                        <?php if (empty($classGroups)): ?>
                            <div class="empty-state">
                                <i class="fas fa-layer-group"></i>
                                <p>No class groups yet</p>
                                <span>Add class groups to organize students</span>
                            </div>
                        <?php else: ?>
                            <div class="class-groups-list">
                                <?php foreach ($classGroups as $group): 
                                    $groupStudentCount = $db->fetchOne(
                                        "SELECT COUNT(*) as count FROM students WHERE class_group_id = ?",
                                        [$group['class_group_id']]
                                    )['count'] ?? 0;
                                ?>
                                    <div class="class-group-item">
                                        <div class="class-group-info">
                                            <div class="class-group-header">
                                                <span class="group-code-badge"><?= htmlspecialchars($group['group_code'] ?? 'N/A') ?></span>
                                                <div class="class-group-name"><?= htmlspecialchars($group['class_group_name']) ?></div>
                                            </div>
                                            <div class="class-group-meta">
                                                <span class="badge badge-info"><?= htmlspecialchars($group['level_name'] ?? 'N/A') ?></span>
                                                <span class="badge badge-secondary"><?= htmlspecialchars($group['year_name'] ?? 'N/A') ?></span>
                                                <span><i class="fas fa-users"></i> <?= $groupStudentCount ?> students</span>
                                            </div>
                                        </div>
                                        <div class="class-group-actions">
                                            <?php if ($groupStudentCount == 0): ?>
                                                <form method="POST" action="" style="display: inline;" 
                                                      onsubmit="return confirm('Delete this class group?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_class_group">
                                                    <input type="hidden" name="class_group_id" value="<?= $group['class_group_id'] ?>">
                                                    <button type="submit" class="btn btn-ghost btn-sm action-delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="btn btn-ghost btn-sm disabled" title="Cannot delete - has students">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    
    <script>
        function toggleAddClassForm() {
            const form = document.getElementById('addClassForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            // Hide academic year form if open
            document.getElementById('addAcademicYearForm').style.display = 'none';
        }

        function toggleAcademicYearForm() {
            const form = document.getElementById('addAcademicYearForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        // Auto-fill year name when code is entered
        const yearCodeInput = document.getElementById('year_code');
        const yearNameInput = document.getElementById('year_name');
        
        yearCodeInput?.addEventListener('blur', function() {
            if (this.value && !yearNameInput.value) {
                const code = this.value.toUpperCase();
                yearNameInput.value = `Academic Year ${code.replace('-', '/')}`;
            }
        });
    
        // Auto-generate group code based on programme and level selection
        const programmeCode = "<?= htmlspecialchars($programme['programme_code']) ?>";
        const levelSelect = document.getElementById('level_id');
        const groupCodeInput = document.getElementById('group_code');
    
        levelSelect?.addEventListener('change', function() {
            // Only suggest a code prefix if user hasn't typed anything
            // The actual code is auto-generated on server if left blank
            if (this.value && !groupCodeInput.value) {
                const levelText = this.options[this.selectedIndex].text;
                const levelNum = levelText.match(/\d+/)?.[0] || this.value;
                groupCodeInput.placeholder = `e.g., ${programmeCode.substring(0, 3).toUpperCase()}${levelNum}-A`;
            }
        });
    
        // Auto-dismiss alerts
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    </script>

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

        .breadcrumb-item:hover { color: var(--color-primary); }
        .breadcrumb-item.active { color: var(--color-text-primary); }
        .breadcrumb-separator { color: var(--color-text-tertiary); font-size: 10px; }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: var(--space-16);
            margin-bottom: var(--space-24);
        }

        @media (max-width: 1024px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px) { .stats-row { grid-template-columns: 1fr; } }

        .stat-card-compact {
            display: flex;
            align-items: center;
            gap: var(--space-16);
            padding: var(--space-16) var(--space-20);
        }

        .stat-card-compact .stat-card-icon { margin-bottom: 0; }
        .stat-card-info { flex: 1; }
        .stat-card-compact .stat-card-value { font-size: var(--font-size-20); margin-bottom: 0; }
        .stat-card-compact .stat-card-label { font-size: var(--font-size-12); }

        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-24);
        }

        @media (max-width: 1024px) { .edit-grid { grid-template-columns: 1fr; } }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-20);
        }

        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }

        .form-textarea { min-height: 100px; resize: vertical; }

        .optional-label {
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-normal);
            color: var(--color-text-tertiary);
            font-style: italic;
        }

        .error-list {
            margin: 0;
            padding-left: var(--space-16);
        }

        .error-list li { margin-bottom: var(--space-4); }
        .error-list li:last-child { margin-bottom: 0; }

        .action-delete-btn {
            color: var(--color-text-secondary);
        }

        .action-delete-btn:hover {
            color: var(--color-error);
            background: var(--color-error-light);
        }

        .add-class-form {
            background: var(--color-gray-50);
            padding: var(--space-16);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-20);
            border: 1px dashed var(--color-border);
        }

        .add-class-form .form-row {
            margin-bottom: var(--space-16);
        }

        .add-year-form {
            background: var(--color-primary-pale);
            padding: var(--space-20);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-20);
            border: 2px solid var(--color-primary);
        }

        .add-year-form .form-row {
            margin-bottom: var(--space-16);
        }

        .add-year-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-16);
            padding-bottom: var(--space-12);
            border-bottom: 1px solid var(--color-primary-light);
        }

        .add-year-header h4 {
            margin: 0;
            font-size: var(--font-size-16);
            font-weight: var(--font-weight-semibold);
            color: var(--color-primary-dark);
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .btn-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: var(--space-8);
            color: var(--color-text-secondary);
            border-radius: var(--radius-sm);
        }

        .btn-close:hover {
            background: var(--color-gray-100);
            color: var(--color-text-primary);
        }

        .btn-link-small {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--color-primary);
            font-size: var(--font-size-12);
            padding: var(--space-2) var(--space-6);
            margin-left: var(--space-8);
            border-radius: var(--radius-sm);
            transition: all var(--duration-fast);
        }

        .btn-link-small:hover {
            background: var(--color-primary-pale);
            text-decoration: none;
        }

        .btn-link-small i {
            margin-right: var(--space-4);
        }

        .form-checkbox {
            display: flex;
            align-items: center;
            gap: var(--space-10);
            cursor: pointer;
            user-select: none;
        }

        .form-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--color-primary);
        }

        .checkbox-label {
            font-size: var(--font-size-14);
            color: var(--color-text-primary);
        }

        .form-helper-warning {
            color: var(--color-warning-dark);
            background: var(--color-warning-light);
            padding: var(--space-8) var(--space-12);
            border-radius: var(--radius-sm);
            margin-top: var(--space-8);
        }

        .form-helper-warning i {
            margin-right: var(--space-6);
        }

        .empty-state {
            text-align: center;
            padding: var(--space-32);
            color: var(--color-text-tertiary);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: var(--space-16);
        }

        .empty-state p {
            font-weight: var(--font-weight-medium);
            color: var(--color-text-secondary);
            margin-bottom: var(--space-4);
        }

        .class-groups-list {
            display: flex;
            flex-direction: column;
            gap: var(--space-12);
        }

        .class-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-12) var(--space-16);
            background: var(--color-gray-50);
            border-radius: var(--radius-md);
            border: 1px solid var(--color-border-light);
        }

        .class-group-item:hover {
            border-color: var(--color-primary-pale);
        }

        .class-group-header {
            display: flex;
            align-items: center;
            gap: var(--space-12);
            margin-bottom: var(--space-8);
        }

        .group-code-badge {
            font-family: 'SF Mono', Monaco, monospace;
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-medium);
            color: var(--color-primary);
            background: var(--color-primary-pale);
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-sm);
        }

        .class-group-name {
            font-weight: var(--font-weight-medium);
            color: var(--color-text-primary);
        }

        .class-group-meta {
            display: flex;
            align-items: center;
            gap: var(--space-12);
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .class-group-meta i { margin-right: var(--space-4); }

        .action-delete {
            color: var(--color-text-tertiary);
        }

        .action-delete:hover {
            color: var(--color-error);
            background: var(--color-error-light);
        }

        .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .alert {
            transition: opacity 0.3s, transform 0.3s;
        }

        .alert-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: var(--space-8);
            color: inherit;
            opacity: 0.6;
        }

        .alert-close:hover { opacity: 1; }
    </style>
</body>
</html>
