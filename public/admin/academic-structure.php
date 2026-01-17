<?php
/**
 * Academic Structure Management (Unified)
 * Consolidated page for Academic Years, Semesters, Levels, and Class Groups
 * DocBridge-inspired modern UI design with tabs
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Academic Structure';
$db = Database::getInstance();

// Get active tab from URL parameter
$activeTab = $_GET['tab'] ?? 'years';

// Get all data for all tabs
$academicYears = $db->fetchAll("SELECT * FROM academic_years ORDER BY start_date DESC");
$semesters = $db->fetchAll(
    "SELECT s.*, ay.year_name 
     FROM semesters s
     LEFT JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
     ORDER BY s.start_date DESC"
);
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY level_order ASC");
$classGroups = $db->fetchAll(
    "SELECT cg.*, p.programme_name, l.level_name, ay.year_name
     FROM class_groups cg
     LEFT JOIN programmes p ON cg.programme_id = p.programme_id
     LEFT JOIN levels l ON cg.level_id = l.level_id
     LEFT JOIN academic_years ay ON cg.academic_year_id = ay.academic_year_id
     ORDER BY cg.class_group_name ASC"
);

clearFlashData();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../../app/views/components/head.php'; ?>
</head>
<body>
    <div class="app-container">
        <?php include __DIR__ . '/../../app/views/components/admin-sidebar.php'; ?>

        <main class="main-content">
            <!-- Top Navigation Area -->
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-sitemap"></i>
                        Academic Structure
                    </h1>
                    <p class="page-subtitle">Manage academic years, semesters, levels, and class groups</p>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <span class="alert-content"><?= htmlspecialchars($_SESSION['success']) ?></span>
                    <button class="alert-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error alert-dismissible">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <span class="alert-content"><?= htmlspecialchars($_SESSION['error']) ?></span>
                    <button class="alert-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Tabs Navigation -->
            <div class="tabs-container">
                <div class="tabs-header">
                    <button class="tab-btn <?= $activeTab === 'years' ? 'active' : '' ?>" data-tab="years">
                        <i class="fas fa-calendar-alt"></i>
                        Academic Years
                        <span class="tab-badge"><?= count($academicYears) ?></span>
                    </button>
                    <button class="tab-btn <?= $activeTab === 'semesters' ? 'active' : '' ?>" data-tab="semesters">
                        <i class="fas fa-calendar-week"></i>
                        Semesters
                        <span class="tab-badge"><?= count($semesters) ?></span>
                    </button>
                    <button class="tab-btn <?= $activeTab === 'levels' ? 'active' : '' ?>" data-tab="levels">
                        <i class="fas fa-layer-group"></i>
                        Levels
                        <span class="tab-badge"><?= count($levels) ?></span>
                    </button>
                    <button class="tab-btn <?= $activeTab === 'groups' ? 'active' : '' ?>" data-tab="groups">
                        <i class="fas fa-users-class"></i>
                        Class Groups
                        <span class="tab-badge"><?= count($classGroups) ?></span>
                    </button>
                </div>

                <!-- Tab Content -->
                <div class="tabs-content">
                    <!-- Academic Years Tab -->
                    <div class="tab-pane <?= $activeTab === 'years' ? 'active' : '' ?>" id="years">
                        <div class="tab-header">
                            <h2 class="tab-title">Academic Years</h2>
                            <button type="button" class="btn btn-primary" onclick="openModal('yearModal')">
                                <i class="fas fa-plus"></i> Add Academic Year
                            </button>
                        </div>
                        
                        <?php if (empty($academicYears)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-calendar-times"></i></div>
                                <div class="empty-state-title">No Academic Years Found</div>
                                <div class="empty-state-text">Get started by creating your first academic year</div>
                                <button type="button" class="btn btn-primary" onclick="openModal('yearModal')">
                                    <i class="fas fa-plus"></i> Add Academic Year
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="data-table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Year Code</th>
                                            <th>Year Name</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Status</th>
                                            <th>Current</th>
                                            <th class="table-cell-actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($academicYears as $year): ?>
                                            <tr>
                                                <td><span class="badge badge-secondary"><?= htmlspecialchars($year['year_code']) ?></span></td>
                                                <td class="table-cell-name"><?= htmlspecialchars($year['year_name']) ?></td>
                                                <td><?= formatDateTime($year['start_date'], 'M d, Y') ?></td>
                                                <td><?= formatDateTime($year['end_date'], 'M d, Y') ?></td>
                                                <td>
                                                    <span class="badge <?= $year['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                                        <?= ucfirst($year['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($year['is_current']): ?>
                                                        <span class="badge badge-primary">
                                                            <i class="fas fa-check"></i> Current
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="table-cell-actions">
                                                    <div class="table-row-actions">
                                                        <button type="button" onclick="openEditModal('yearEditModal', <?= $year['academic_year_id'] ?>, 'academic_year')" 
                                                           class="table-action-btn" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="/admin/academic-years/delete.php?id=<?= $year['academic_year_id'] ?>" 
                                                           class="table-action-btn action-delete" title="Delete"
                                                           onclick="return confirm('Delete this academic year?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Semesters Tab -->
                    <div class="tab-pane <?= $activeTab === 'semesters' ? 'active' : '' ?>" id="semesters">
                        <div class="tab-header">
                            <h2 class="tab-title">Semesters</h2>
                            <button type="button" class="btn btn-primary" onclick="openModal('semesterModal')">
                                <i class="fas fa-plus"></i> Add Semester
                            </button>
                        </div>
                        
                        <?php if (empty($semesters)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-calendar-times"></i></div>
                                <div class="empty-state-title">No Semesters Found</div>
                                <button type="button" class="btn btn-primary" onclick="openModal('semesterModal')">
                                    <i class="fas fa-plus"></i> Add Semester
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="data-table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Semester Code</th>
                                            <th>Semester Name</th>
                                            <th>Academic Year</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Status</th>
                                            <th>Current</th>
                                            <th class="table-cell-actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($semesters as $semester): ?>
                                            <tr>
                                                <td><span class="badge badge-secondary"><?= htmlspecialchars($semester['semester_code']) ?></span></td>
                                                <td class="table-cell-name"><?= htmlspecialchars($semester['semester_name']) ?></td>
                                                <td><?= htmlspecialchars($semester['year_name'] ?? 'N/A') ?></td>
                                                <td><?= formatDateTime($semester['start_date'], 'M d, Y') ?></td>
                                                <td><?= formatDateTime($semester['end_date'], 'M d, Y') ?></td>
                                                <td>
                                                    <span class="badge <?= $semester['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                                        <?= ucfirst($semester['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($semester['is_current']): ?>
                                                        <span class="badge badge-primary"><i class="fas fa-check"></i> Current</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="table-cell-actions">
                                                    <div class="table-row-actions">
                                                        <button type="button" onclick="openEditModal('semesterEditModal', <?= $semester['semester_id'] ?>, 'semester')" 
                                                           class="table-action-btn" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="/admin/semesters/delete.php?id=<?= $semester['semester_id'] ?>" 
                                                           class="table-action-btn action-delete" title="Delete"
                                                           onclick="return confirm('Delete this semester?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Levels Tab -->
                    <div class="tab-pane <?= $activeTab === 'levels' ? 'active' : '' ?>" id="levels">
                        <div class="tab-header">
                            <h2 class="tab-title">Academic Levels</h2>
                            <button type="button" class="btn btn-primary" onclick="openModal('levelModal')">
                                <i class="fas fa-plus"></i> Add Level
                            </button>
                        </div>
                        
                        <?php if (empty($levels)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-layer-group"></i></div>
                                <div class="empty-state-title">No Levels Found</div>
                                <button type="button" class="btn btn-primary" onclick="openModal('levelModal')">
                                    <i class="fas fa-plus"></i> Add Level
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="data-table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Level Code</th>
                                            <th>Level Name</th>
                                            <th>Created</th>
                                            <th class="table-cell-actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($levels as $level): ?>
                                            <tr>
                                                <td><span class="badge badge-info"><?= $level['level_order'] ?></span></td>
                                                <td><span class="badge badge-secondary"><?= htmlspecialchars($level['level_code']) ?></span></td>
                                                <td class="table-cell-name"><?= htmlspecialchars($level['level_name']) ?></td>
                                                <td><?= formatDateTime($level['created_at'], 'M d, Y') ?></td>
                                                <td class="table-cell-actions">
                                                    <div class="table-row-actions">
                                                        <button type="button" onclick="openEditModal('levelEditModal', <?= $level['level_id'] ?>, 'level')" 
                                                           class="table-action-btn" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="/admin/levels/delete.php?id=<?= $level['level_id'] ?>" 
                                                           class="table-action-btn action-delete" title="Delete"
                                                           onclick="return confirm('Delete this level?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Class Groups Tab -->
                    <div class="tab-pane <?= $activeTab === 'groups' ? 'active' : '' ?>" id="groups">
                        <div class="tab-header">
                            <h2 class="tab-title">Class Groups</h2>
                            <button type="button" class="btn btn-primary" onclick="openModal('groupModal')">
                                <i class="fas fa-plus"></i> Add Class Group
                            </button>
                        </div>
                        
                        <?php if (empty($classGroups)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-users"></i></div>
                                <div class="empty-state-title">No Class Groups Found</div>
                                <button type="button" class="btn btn-primary" onclick="openModal('groupModal')">
                                    <i class="fas fa-plus"></i> Add Class Group
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="data-table-wrapper">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Group Code</th>
                                            <th>Class Name</th>
                                            <th>Programme</th>
                                            <th>Level</th>
                                            <th>Academic Year</th>
                                            <th>Status</th>
                                            <th class="table-cell-actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classGroups as $group): ?>
                                            <tr>
                                                <td><span class="badge badge-secondary"><?= htmlspecialchars($group['group_code']) ?></span></td>
                                                <td class="table-cell-name"><?= htmlspecialchars($group['class_group_name']) ?></td>
                                                <td><?= htmlspecialchars($group['programme_name'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($group['level_name'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($group['year_name'] ?? 'N/A') ?></td>
                                                <td>
                                                    <span class="badge <?= $group['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                                        <?= ucfirst($group['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="table-cell-actions">
                                                    <div class="table-row-actions">
                                                        <button type="button" onclick="openEditModal('groupEditModal', <?= $group['class_group_id'] ?>, 'class_group')" 
                                                           class="table-action-btn" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="/admin/class-groups/delete.php?id=<?= $group['class_group_id'] ?>" 
                                                           class="table-action-btn action-delete" title="Delete"
                                                           onclick="return confirm('Delete this class group?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Forms -->
    <!-- Academic Year Modal -->
    <div id="yearModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-alt"></i> Add Academic Year</h2>
                <button type="button" class="modal-close" onclick="closeModal('yearModal')">&times;</button>
            </div>
            <form id="yearForm" onsubmit="submitForm(event, 'yearForm', '/admin/api/create-academic-year.php', 'years')">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    
                    <div id="yearErrors" class="form-errors" style="display: none;"></div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="year_code" class="form-label required">Year Code</label>
                            <input type="text" id="year_code" name="year_code" class="form-input" 
                                   placeholder="e.g., 2024-2025" required maxlength="50">
                        </div>
                        <div class="form-group">
                            <label for="year_name" class="form-label required">Year Name</label>
                            <input type="text" id="year_name" name="year_name" class="form-input" 
                                   placeholder="e.g., Academic Year 2024/2025" required maxlength="100">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date" class="form-label required">Start Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="end_date" class="form-label required">End Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="year_status" class="form-label">Status</label>
                            <select id="year_status" name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <div class="form-checkbox">
                                <input type="checkbox" id="is_current" name="is_current" value="1">
                                <label for="is_current">Set as current academic year</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('yearModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Academic Year
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Semester Modal -->
    <div id="semesterModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-week"></i> Add Semester</h2>
                <button type="button" class="modal-close" onclick="closeModal('semesterModal')">&times;</button>
            </div>
            <form id="semesterForm" onsubmit="submitForm(event, 'semesterForm', '/admin/api/create-semester.php', 'semesters')">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    
                    <div id="semesterErrors" class="form-errors" style="display: none;"></div>
                    
                    <div class="form-group">
                        <label for="semester_academic_year" class="form-label required">Academic Year</label>
                        <select id="semester_academic_year" name="academic_year_id" class="form-select" required>
                            <option value="">Select Academic Year</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="semester_code" class="form-label required">Semester Code</label>
                            <input type="text" id="semester_code" name="semester_code" class="form-input" 
                                   placeholder="e.g., SEM1-2024" required maxlength="50">
                        </div>
                        <div class="form-group">
                            <label for="semester_name" class="form-label required">Semester Name</label>
                            <input type="text" id="semester_name" name="semester_name" class="form-input" 
                                   placeholder="e.g., First Semester" required maxlength="100">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="semester_start_date" class="form-label required">Start Date</label>
                            <input type="date" id="semester_start_date" name="start_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="semester_end_date" class="form-label required">End Date</label>
                            <input type="date" id="semester_end_date" name="end_date" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="semester_status" class="form-label">Status</label>
                            <select id="semester_status" name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <div class="form-checkbox">
                                <input type="checkbox" id="semester_is_current" name="is_current" value="1">
                                <label for="semester_is_current">Set as current semester</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('semesterModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Semester
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Level Modal -->
    <div id="levelModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-layer-group"></i> Add Level</h2>
                <button type="button" class="modal-close" onclick="closeModal('levelModal')">&times;</button>
            </div>
            <form id="levelForm" onsubmit="submitForm(event, 'levelForm', '/admin/api/create-level.php', 'levels')">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    
                    <div id="levelErrors" class="form-errors" style="display: none;"></div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="level_code" class="form-label required">Level Code</label>
                            <input type="text" id="level_code" name="level_code" class="form-input" 
                                   placeholder="e.g., L1" required maxlength="20">
                        </div>
                        <div class="form-group">
                            <label for="level_name" class="form-label required">Level Name</label>
                            <input type="text" id="level_name" name="level_name" class="form-input" 
                                   placeholder="e.g., Level 1" required maxlength="100">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="level_order" class="form-label required">Level Order</label>
                        <input type="number" id="level_order" name="level_order" class="form-input" 
                               min="1" required>
                        <small class="form-text-muted">Display order (lower numbers appear first)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('levelModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Level
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Class Group Modal -->
    <div id="groupModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-users-class"></i> Add Class Group</h2>
                <button type="button" class="modal-close" onclick="closeModal('groupModal')">&times;</button>
            </div>
            <form id="groupForm" onsubmit="submitForm(event, 'groupForm', '/admin/api/create-class-group.php', 'groups')">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    
                    <div id="groupErrors" class="form-errors" style="display: none;"></div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="group_code" class="form-label required">Group Code</label>
                            <input type="text" id="group_code" name="group_code" class="form-input" 
                                   placeholder="e.g., NUR-L1-A" required maxlength="20">
                        </div>
                        <div class="form-group">
                            <label for="class_group_name" class="form-label required">Class Group Name</label>
                            <input type="text" id="class_group_name" name="class_group_name" class="form-input" 
                                   placeholder="e.g., Nursing Level 1 - Group A" required maxlength="100">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="group_programme" class="form-label required">Programme</label>
                        <select id="group_programme" name="programme_id" class="form-select" required>
                            <option value="">Select Programme</option>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="group_level" class="form-label required">Level</label>
                            <select id="group_level" name="level_id" class="form-select" required>
                                <option value="">Select Level</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="group_academic_year" class="form-label required">Academic Year</label>
                            <select id="group_academic_year" name="academic_year_id" class="form-select" required>
                                <option value="">Select Academic Year</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="group_status" class="form-label">Status</label>
                        <select id="group_status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('groupModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Class Group
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Academic Year Modal -->
    <div id="yearEditModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Academic Year</h2>
                <button type="button" class="modal-close" onclick="closeModal('yearEditModal')">&times;</button>
            </div>
            <form id="yearEditForm" onsubmit="submitForm(event, 'yearEditForm', '/admin/api/update-academic-year.php', 'years')">
                <div class="modal-body">
                    <div class="form-errors" style="display: none;"></div>
                    
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="year_id" id="edit_year_id">
                    
                    <div class="form-group">
                        <label for="edit_year_code" class="form-label required">Year Code</label>
                        <input type="text" id="edit_year_code" name="year_code" class="form-input" 
                               placeholder="e.g., 2024-2025" maxlength="20" required>
                        <small class="form-help">Unique identifier for the academic year</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_year_name" class="form-label required">Year Name</label>
                        <input type="text" id="edit_year_name" name="year_name" class="form-input" 
                               placeholder="e.g., Academic Year 2024/2025" maxlength="100" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_year_start_date" class="form-label required">Start Date</label>
                            <input type="date" id="edit_year_start_date" name="start_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_year_end_date" class="form-label required">End Date</label>
                            <input type="date" id="edit_year_end_date" name="end_date" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-checkbox">
                            <input type="checkbox" id="edit_year_is_current" name="is_current" value="1">
                            <span class="checkbox-label">Set as Current Academic Year</span>
                        </label>
                        <small class="form-help">Only one academic year can be current at a time</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_year_status" class="form-label">Status</label>
                        <select id="edit_year_status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('yearEditModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Academic Year
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Semester Modal -->
    <div id="semesterEditModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Semester</h2>
                <button type="button" class="modal-close" onclick="closeModal('semesterEditModal')">&times;</button>
            </div>
            <form id="semesterEditForm" onsubmit="submitForm(event, 'semesterEditForm', '/admin/api/update-semester.php', 'semesters')">
                <div class="modal-body">
                    <div class="form-errors" style="display: none;"></div>
                    
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="semester_id" id="edit_semester_id">
                    
                    <div class="form-group">
                        <label for="edit_semester_code" class="form-label required">Semester Code</label>
                        <input type="text" id="edit_semester_code" name="semester_code" class="form-input" 
                               placeholder="e.g., SEM1-2024" maxlength="20" required>
                        <small class="form-help">Unique identifier for the semester</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_semester_name" class="form-label required">Semester Name</label>
                        <input type="text" id="edit_semester_name" name="semester_name" class="form-input" 
                               placeholder="e.g., First Semester" maxlength="100" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_semester_start_date" class="form-label required">Start Date</label>
                            <input type="date" id="edit_semester_start_date" name="start_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_semester_end_date" class="form-label required">End Date</label>
                            <input type="date" id="edit_semester_end_date" name="end_date" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_semester_academic_year" class="form-label required">Academic Year</label>
                        <select id="edit_semester_academic_year" name="academic_year_id" class="form-select" required>
                            <option value="">Select Academic Year</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-checkbox">
                            <input type="checkbox" id="edit_semester_is_current" name="is_current" value="1">
                            <span class="checkbox-label">Set as Current Semester</span>
                        </label>
                        <small class="form-help">Only one semester can be current at a time</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_semester_status" class="form-label">Status</label>
                        <select id="edit_semester_status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('semesterEditModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Semester
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Level Modal -->
    <div id="levelEditModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Level</h2>
                <button type="button" class="modal-close" onclick="closeModal('levelEditModal')">&times;</button>
            </div>
            <form id="levelEditForm" onsubmit="submitForm(event, 'levelEditForm', '/admin/api/update-level.php', 'levels')">
                <div class="modal-body">
                    <div class="form-errors" style="display: none;"></div>
                    
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="level_id" id="edit_level_id">
                    
                    <div class="form-group">
                        <label for="edit_level_code" class="form-label required">Level Code</label>
                        <input type="text" id="edit_level_code" name="level_code" class="form-input" 
                               placeholder="e.g., L100" maxlength="10" required>
                        <small class="form-help">Unique identifier for the level (e.g., L100, L200)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_level_name" class="form-label required">Level Name</label>
                        <input type="text" id="edit_level_name" name="level_name" class="form-input" 
                               placeholder="e.g., Level 100" maxlength="50" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_level_order" class="form-label required">Display Order</label>
                        <input type="number" id="edit_level_order" name="level_order" class="form-input" 
                               min="1" max="999" required>
                        <small class="form-help">Order in which this level appears (lower numbers appear first)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_level_status" class="form-label">Status</label>
                        <select id="edit_level_status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('levelEditModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Level
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Class Group Modal -->
    <div id="groupEditModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Class Group</h2>
                <button type="button" class="modal-close" onclick="closeModal('groupEditModal')">&times;</button>
            </div>
            <form id="groupEditForm" onsubmit="submitForm(event, 'groupEditForm', '/admin/api/update-class-group.php', 'groups')">
                <div class="modal-body">
                    <div class="form-errors" style="display: none;"></div>
                    
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="group_id" id="edit_group_id">
                    
                    <div class="form-group">
                        <label for="edit_group_code" class="form-label required">Group Code</label>
                        <input type="text" id="edit_group_code" name="group_code" class="form-input" 
                               placeholder="e.g., CS-A" maxlength="20" required>
                        <small class="form-help">Unique identifier for the class group</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_group_name" class="form-label required">Group Name</label>
                        <input type="text" id="edit_group_name" name="group_name" class="form-input" 
                               placeholder="e.g., Computer Science Group A" maxlength="100" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_group_programme" class="form-label required">Programme</label>
                            <select id="edit_group_programme" name="programme_id" class="form-select" required>
                                <option value="">Select Programme</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_group_level" class="form-label required">Level</label>
                            <select id="edit_group_level" name="level_id" class="form-select" required>
                                <option value="">Select Level</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_group_academic_year" class="form-label required">Academic Year</label>
                            <select id="edit_group_academic_year" name="academic_year_id" class="form-select" required>
                                <option value="">Select Academic Year</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_group_status" class="form-label">Status</label>
                        <select id="edit_group_status" name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('groupEditModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Class Group
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <style>
        /* Tabs Styling */
        .tabs-container {
            background: var(--color-surface);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .tabs-header {
            display: flex;
            background: var(--color-gray-50);
            border-bottom: 2px solid var(--color-border-light);
            overflow-x: auto;
            scrollbar-width: thin;
        }

        .tab-btn {
            display: inline-flex;
            align-items: center;
            gap: var(--space-8);
            padding: var(--space-16) var(--space-24);
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-medium);
            color: var(--color-text-secondary);
            cursor: pointer;
            transition: all var(--duration-fast);
            white-space: nowrap;
        }

        .tab-btn:hover {
            background: var(--color-gray-100);
            color: var(--color-text-primary);
        }

        .tab-btn.active {
            background: var(--color-surface);
            color: var(--color-primary);
            border-bottom-color: var(--color-primary);
        }

        .tab-badge {
            padding: 2px 8px;
            background: var(--color-gray-200);
            border-radius: var(--radius-full);
            font-size: var(--font-size-11);
            font-weight: var(--font-weight-semibold);
        }

        .tab-btn.active .tab-badge {
            background: var(--color-primary-light);
            color: var(--color-primary);
        }

        .tabs-content {
            padding: var(--space-24);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .tab-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-24);
            padding-bottom: var(--space-16);
            border-bottom: 1px solid var(--color-border-light);
        }

        .tab-title {
            font-size: var(--font-size-20);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin: 0;
        }

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: #ffffff;
            margin: auto;
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 600px;
            animation: slideDown 0.3s;
            position: relative;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-20) var(--space-24);
            border-bottom: 1px solid #e5e7eb;
            background-color: #ffffff;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }

        .modal-header h2 {
            margin: 0;
            font-size: var(--font-size-18);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 28px;
            font-weight: bold;
            color: var(--color-text-secondary);
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-sm);
            transition: all var(--duration-fast);
        }

        .modal-close:hover {
            background: var(--color-gray-100);
            color: var(--color-text-primary);
        }

        .modal-body {
            padding: var(--space-24);
            max-height: 60vh;
            overflow-y: auto;
            background-color: #ffffff;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: var(--space-12);
            padding: var(--space-16) var(--space-24);
            border-top: 1px solid #e5e7eb;
            background: #f9fafb;
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
        }

        .form-errors {
            background: var(--color-error-light);
            color: var(--color-error);
            border: 1px solid var(--color-error);
            border-radius: var(--radius-md);
            padding: var(--space-12) var(--space-16);
            margin-bottom: var(--space-16);
        }

        .form-errors ul {
            margin: 0;
            padding-left: var(--space-20);
        }

        .form-errors li {
            margin: var(--space-4) 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .tabs-header {
                flex-wrap: nowrap;
            }

            .tab-btn {
                padding: var(--space-12) var(--space-16);
                font-size: var(--font-size-13);
            }

            .tab-header {
                flex-direction: column;
                gap: var(--space-12);
                align-items: flex-start;
            }

            .tab-header .btn {
                width: 100%;
            }

            .modal-content {
                width: 95%;
                margin: var(--space-16);
            }

            .modal-body {
                max-height: 70vh;
            }
        }
    </style>
    
    <script>
        // Tab switching functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabName = this.dataset.tab;
                    
                    // Update URL without reload
                    const url = new URL(window.location);
                    url.searchParams.set('tab', tabName);
                    window.history.pushState({}, '', url);

                    // Update active tab button
                    tabBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');

                    // Update active tab pane
                    tabPanes.forEach(pane => pane.classList.remove('active'));
                    document.getElementById(tabName).classList.add('active');
                });
            });

            // Auto-dismiss alerts
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 300);
                }, 4000);
            });
        });

        // Modal functions
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Load dropdown data when opening modals
            if (modalId === 'semesterModal') {
                loadAcademicYears('semester_academic_year');
            } else if (modalId === 'groupModal') {
                loadAcademicYears('group_academic_year');
                loadProgrammes();
                loadLevels('group_level');
            } else if (modalId === 'levelModal') {
                loadNextLevelOrder();
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            
            modal.classList.remove('show');
            document.body.style.overflow = '';
            
            // Reset form and errors
            const form = modal.querySelector('form');
            if (form) form.reset();
            
            const errorDiv = modal.querySelector('.form-errors');
            if (errorDiv) {
                errorDiv.style.display = 'none';
                errorDiv.innerHTML = '';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeModal(event.target.id);
            }
        }

        // Load dropdown data functions
        async function loadAcademicYears(selectId) {
            try {
                const response = await fetch('/admin/api/get-dropdown-data.php?type=academic_years');
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById(selectId);
                    select.innerHTML = '<option value="">Select Academic Year</option>';
                    result.data.forEach(year => {
                        select.innerHTML += `<option value="${year.academic_year_id}">${year.year_name} (${year.year_code})</option>`;
                    });
                }
            } catch (error) {
                console.error('Error loading academic years:', error);
            }
        }

        async function loadProgrammes() {
            try {
                const response = await fetch('/admin/api/get-dropdown-data.php?type=programmes');
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById('group_programme');
                    select.innerHTML = '<option value="">Select Programme</option>';
                    result.data.forEach(programme => {
                        select.innerHTML += `<option value="${programme.programme_id}">${programme.programme_name}</option>`;
                    });
                }
            } catch (error) {
                console.error('Error loading programmes:', error);
            }
        }

        async function loadLevels(selectId) {
            try {
                const response = await fetch('/admin/api/get-dropdown-data.php?type=levels');
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById(selectId);
                    select.innerHTML = '<option value="">Select Level</option>';
                    result.data.forEach(level => {
                        select.innerHTML += `<option value="${level.level_id}">${level.level_name}</option>`;
                    });
                }
            } catch (error) {
                console.error('Error loading levels:', error);
            }
        }

        async function loadNextLevelOrder() {
            try {
                const response = await fetch('/admin/api/get-dropdown-data.php?type=next_level_order');
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('level_order').value = result.next_order;
                }
            } catch (error) {
                console.error('Error loading next level order:', error);
            }
        }

        // Form submission handler
        async function submitForm(event, formId, apiUrl, tabName) {
            event.preventDefault();
            
            const form = document.getElementById(formId);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            const errorDiv = form.querySelector('.form-errors');
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            
            // Hide previous errors
            errorDiv.style.display = 'none';
            errorDiv.innerHTML = '';
            
            try {
                const formData = new FormData(form);
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    showAlert('success', result.message);
                    
                    // Close modal
                    const modalId = form.closest('.modal').id;
                    closeModal(modalId);
                    
                    // Refresh page to show new data
                    setTimeout(() => {
                        window.location.href = `/admin/academic-structure.php?tab=${tabName}`;
                    }, 500);
                } else {
                    // Show error messages
                    if (result.errors && Array.isArray(result.errors)) {
                        errorDiv.innerHTML = '<ul>' + result.errors.map(err => `<li>${err}</li>`).join('') + '</ul>';
                    } else {
                        errorDiv.innerHTML = result.message || 'An error occurred. Please try again.';
                    }
                    errorDiv.style.display = 'block';
                    
                    // Re-enable submit button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            } catch (error) {
                console.error('Form submission error:', error);
                errorDiv.innerHTML = 'An unexpected error occurred. Please try again.';
                errorDiv.style.display = 'block';
                
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        }

        // Show alert function
        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible`;
            alertDiv.style.position = 'fixed';
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            alertDiv.style.zIndex = '10000';
            alertDiv.style.minWidth = '300px';
            
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            alertDiv.innerHTML = `
                <span class="alert-icon"><i class="fas ${icon}"></i></span>
                <span class="alert-content">${message}</span>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Auto dismiss after 4 seconds
            setTimeout(() => {
                alertDiv.style.opacity = '0';
                alertDiv.style.transform = 'translateY(-10px)';
                setTimeout(() => alertDiv.remove(), 300);
            }, 4000);
        }

        // Open edit modal and load record data
        async function openEditModal(modalId, recordId, recordType) {
            try {
                // Show loading state
                const modal = document.getElementById(modalId);
                if (!modal) {
                    console.error('Modal not found:', modalId);
                    return;
                }
                
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
                
                // Fetch record data
                const response = await fetch(`/admin/api/get-record.php?type=${recordType}&id=${recordId}`);
                const result = await response.json();
                
                if (!result.success) {
                    showAlert('error', result.message || 'Failed to load record data');
                    closeModal(modalId);
                    return;
                }
                
                const data = result.data;
                
                // Populate form fields based on record type
                if (recordType === 'academic_year') {
                    document.getElementById('edit_year_id').value = data.academic_year_id;
                    document.getElementById('edit_year_code').value = data.year_code;
                    document.getElementById('edit_year_name').value = data.year_name;
                    document.getElementById('edit_year_start_date').value = data.start_date;
                    document.getElementById('edit_year_end_date').value = data.end_date;
                    document.getElementById('edit_year_is_current').checked = data.is_current == '1' || data.is_current === true;
                    document.getElementById('edit_year_status').value = data.status;
                } else if (recordType === 'semester') {
                    // Load academic years dropdown first
                    await loadAcademicYears('edit_semester_academic_year');
                    
                    document.getElementById('edit_semester_id').value = data.semester_id;
                    document.getElementById('edit_semester_code').value = data.semester_code;
                    document.getElementById('edit_semester_name').value = data.semester_name;
                    document.getElementById('edit_semester_start_date').value = data.start_date;
                    document.getElementById('edit_semester_end_date').value = data.end_date;
                    document.getElementById('edit_semester_academic_year').value = data.academic_year_id;
                    document.getElementById('edit_semester_is_current').checked = data.is_current == '1' || data.is_current === true;
                    document.getElementById('edit_semester_status').value = data.status;
                } else if (recordType === 'level') {
                    document.getElementById('edit_level_id').value = data.level_id;
                    document.getElementById('edit_level_code').value = data.level_code;
                    document.getElementById('edit_level_name').value = data.level_name;
                    document.getElementById('edit_level_order').value = data.level_order;
                    document.getElementById('edit_level_status').value = data.status;
                } else if (recordType === 'class_group') {
                    // Load all dropdowns first
                    await Promise.all([
                        loadAcademicYears('edit_group_academic_year'),
                        loadProgrammes('edit_group_programme'),
                        loadLevels('edit_group_level')
                    ]);
                    
                    document.getElementById('edit_group_id').value = data.class_group_id;
                    document.getElementById('edit_group_code').value = data.group_code;
                    document.getElementById('edit_group_name').value = data.group_name;
                    document.getElementById('edit_group_programme').value = data.programme_id;
                    document.getElementById('edit_group_level').value = data.level_id;
                    document.getElementById('edit_group_academic_year').value = data.academic_year_id;
                    document.getElementById('edit_group_status').value = data.status;
                }
            } catch (error) {
                console.error('Error loading record:', error);
                showAlert('error', 'An error occurred while loading the record');
                closeModal(modalId);
            }
        }

        // Update loadProgrammes to accept selectId parameter
        async function loadProgrammes(selectId = 'group_programme') {
            try {
                const response = await fetch('/admin/api/get-dropdown-data.php?type=programmes');
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById(selectId);
                    select.innerHTML = '<option value="">Select Programme</option>';
                    result.data.forEach(programme => {
                        select.innerHTML += `<option value="${programme.programme_id}">${programme.programme_name}</option>`;
                    });
                }
            } catch (error) {
                console.error('Error loading programmes:', error);
            }
        }
    </script>
</body>
</html>
