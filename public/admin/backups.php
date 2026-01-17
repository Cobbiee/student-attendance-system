<?php
/**
 * Backup Management Interface
 * Create, view, download, and delete database backups
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Backup Management';
$db = Database::getInstance();

// Define backup directory
$backupDir = __DIR__ . '/../../storage/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$success = '';
$error = '';

// Handle backup creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_backup'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        try {
            $backupFile = createDatabaseBackup($db, $backupDir);
            if ($backupFile) {
                $success = 'Database backup created successfully: ' . basename($backupFile);
                Auth::logAction('create', 'backup', null, 'Created database backup: ' . basename($backupFile));
            } else {
                $error = 'Failed to create backup. Please check server permissions.';
            }
        } catch (Exception $e) {
            $error = 'Backup failed: ' . $e->getMessage();
        }
    }
}

// Handle backup deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_backup'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $filename = basename($_POST['filename'] ?? '');
        $filepath = $backupDir . '/' . $filename;
        
        if ($filename && file_exists($filepath) && strpos($filename, 'sams_backup_') === 0) {
            if (unlink($filepath)) {
                $success = 'Backup deleted successfully: ' . $filename;
                Auth::logAction('delete', 'backup', null, 'Deleted database backup: ' . $filename);
            } else {
                $error = 'Failed to delete backup. Please check server permissions.';
            }
        } else {
            $error = 'Invalid backup file specified.';
        }
    }
}

// Handle backup download
if (isset($_GET['download'])) {
    $filename = basename($_GET['download']);
    $filepath = $backupDir . '/' . $filename;
    
    if ($filename && file_exists($filepath) && strpos($filename, 'sams_backup_') === 0) {
        Auth::logAction('export', 'backup', null, 'Downloaded database backup: ' . $filename);
        
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        readfile($filepath);
        exit;
    } else {
        $error = 'Backup file not found.';
    }
}

/**
 * Create a database backup
 */
function createDatabaseBackup($db, $backupDir) {
    $timestamp = date('Y-m-d_His');
    $filename = "sams_backup_{$timestamp}.sql";
    $filepath = $backupDir . '/' . $filename;
    
    $conn = $db->getConnection();
    $driver = $db->getDriver();
    
    $output = [];
    $output[] = "-- SAMS Database Backup";
    $output[] = "-- Generated: " . date('Y-m-d H:i:s');
    $output[] = "-- Database Driver: " . strtoupper($driver);
    $output[] = "";
    
    // Get all tables
    if ($driver === 'pgsql') {
        $tables = $db->fetchAll(
            "SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename"
        );
        $tableColumn = 'tablename';
    } else {
        $tables = $db->fetchAll("SHOW TABLES");
        $tableColumn = array_keys($tables[0] ?? ['Tables_in_db' => ''])[0];
    }
    
    foreach ($tables as $tableRow) {
        $tableName = $tableRow[$tableColumn];
        
        $output[] = "";
        $output[] = "-- =====================================================";
        $output[] = "-- Table: {$tableName}";
        $output[] = "-- =====================================================";
        $output[] = "";
        
        // Get table data
        $rows = $db->fetchAll("SELECT * FROM {$tableName}");
        
        if (!empty($rows)) {
            $columns = array_keys($rows[0]);
            
            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } elseif (is_numeric($value)) {
                        $values[] = $value;
                    } else {
                        $values[] = "'" . addslashes($value) . "'";
                    }
                }
                
                $output[] = "INSERT INTO {$tableName} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");";
            }
        }
    }
    
    $output[] = "";
    $output[] = "-- End of backup";
    
    // Write to file
    if (file_put_contents($filepath, implode("\n", $output))) {
        return $filepath;
    }
    
    return false;
}

/**
 * Get all backup files
 */
function getBackupFiles($backupDir) {
    $files = [];
    
    if (is_dir($backupDir)) {
        $items = scandir($backupDir, SCANDIR_SORT_DESCENDING);
        foreach ($items as $item) {
            if (strpos($item, 'sams_backup_') === 0 && pathinfo($item, PATHINFO_EXTENSION) === 'sql') {
                $filepath = $backupDir . '/' . $item;
                $files[] = [
                    'filename' => $item,
                    'size' => filesize($filepath),
                    'created' => filemtime($filepath),
                    'path' => $filepath
                ];
            }
        }
    }
    
    return $files;
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Get existing backups
$backups = getBackupFiles($backupDir);
$totalBackupSize = array_sum(array_column($backups, 'size'));

// Get storage info
$diskFreeSpace = disk_free_space($backupDir);
$diskTotalSpace = disk_total_space($backupDir);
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
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-database"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Create, manage, and restore database backups</p>
                </div>
                <div class="page-header-actions">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                        <button type="submit" name="create_backup" class="btn btn-primary" id="createBackupBtn">
                            <i class="fas fa-plus"></i> Create Backup
                        </button>
                    </form>
                </div>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success" id="successAlert">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" id="errorAlert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Storage Statistics -->
            <div class="grid-4 mb-24">
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-info">
                        <i class="fas fa-archive"></i>
                    </div>
                    <div class="stat-card-value"><?= count($backups) ?></div>
                    <div class="stat-card-label">Total Backups</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-warning">
                        <i class="fas fa-hdd"></i>
                    </div>
                    <div class="stat-card-value"><?= formatFileSize($totalBackupSize) ?></div>
                    <div class="stat-card-label">Backup Storage Used</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-success">
                        <i class="fas fa-server"></i>
                    </div>
                    <div class="stat-card-value"><?= formatFileSize($diskFreeSpace) ?></div>
                    <div class="stat-card-label">Disk Space Available</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-icon stat-card-icon-secondary">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-card-value">
                        <?= !empty($backups) ? date('M d, Y', $backups[0]['created']) : 'N/A' ?>
                    </div>
                    <div class="stat-card-label">Last Backup</div>
                </div>
            </div>

            <!-- Backup Information Card -->
            <div class="content-card mb-24">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Backup Information
                    </h2>
                </div>
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-folder"></i></div>
                            <div class="info-content">
                                <span class="info-label">Backup Location</span>
                                <span class="info-value"><code>/storage/backups/</code></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-file-code"></i></div>
                            <div class="info-content">
                                <span class="info-label">Backup Format</span>
                                <span class="info-value">SQL (Plain Text)</span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-database"></i></div>
                            <div class="info-content">
                                <span class="info-label">Database Type</span>
                                <span class="info-value"><?= strtoupper($db->getDriver()) ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-shield-alt"></i></div>
                            <div class="info-content">
                                <span class="info-label">Retention Policy</span>
                                <span class="info-value">Manual management (30 days recommended)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Backups Table -->
            <div class="table-container">
                <div class="table-header">
                    <h2 class="table-title">
                        <i class="fas fa-list-alt"></i>
                        Backup Files
                    </h2>
                    <span class="badge badge-info"><?= count($backups) ?> backup(s)</span>
                </div>
                
                <?php if (empty($backups)): ?>
                    <div class="table-empty">
                        <div class="table-empty-icon"><i class="fas fa-database"></i></div>
                        <div class="table-empty-title">No Backups Found</div>
                        <div class="table-empty-text">No database backups have been created yet. Click "Create Backup" to create your first backup.</div>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Filename</th>
                                    <th>Created</th>
                                    <th>Size</th>
                                    <th>Age</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                    <?php 
                                    $age = time() - $backup['created'];
                                    $ageText = '';
                                    if ($age < 3600) {
                                        $ageText = floor($age / 60) . ' minutes ago';
                                    } elseif ($age < 86400) {
                                        $ageText = floor($age / 3600) . ' hours ago';
                                    } else {
                                        $ageText = floor($age / 86400) . ' days ago';
                                    }
                                    $isOld = $age > (30 * 86400); // Older than 30 days
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="file-info">
                                                <i class="fas fa-file-code file-icon"></i>
                                                <span class="file-name"><?= htmlspecialchars($backup['filename']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="display: flex; flex-direction: column;">
                                                <span><?= date('M d, Y', $backup['created']) ?></span>
                                                <span class="text-muted" style="font-size: 12px;"><?= date('H:i:s', $backup['created']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary"><?= formatFileSize($backup['size']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($isOld): ?>
                                                <span class="badge badge-warning" title="Consider deleting old backups">
                                                    <i class="fas fa-exclamation-triangle"></i> <?= $ageText ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted"><?= $ageText ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <div class="btn-group">
                                                <a href="?download=<?= urlencode($backup['filename']) ?>" class="btn btn-success btn-sm" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <button type="button" class="btn btn-danger btn-sm" title="Delete" 
                                                        onclick="confirmDelete('<?= htmlspecialchars($backup['filename']) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recommendations Card -->
            <div class="content-card mt-24">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-lightbulb"></i>
                        Backup Recommendations
                    </h2>
                </div>
                <div class="card-body">
                    <ul class="recommendations-list">
                        <li>
                            <i class="fas fa-check-circle text-success"></i>
                            <span>Create backups <strong>before</strong> making major system changes or updates</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success"></i>
                            <span>Maintain at least <strong>one weekly backup</strong> for disaster recovery</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success"></i>
                            <span>Download and store backups <strong>off-site</strong> for additional protection</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success"></i>
                            <span>Delete backups older than <strong>30 days</strong> to save storage space</span>
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success"></i>
                            <span>Test backup restoration <strong>periodically</strong> to ensure data integrity</span>
                        </li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-exclamation-triangle text-danger"></i>
                    Confirm Deletion
                </h3>
                <button type="button" class="modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this backup?</p>
                <p><strong id="deleteFilename"></strong></p>
                <p class="text-danger"><i class="fas fa-exclamation-circle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeDeleteModal()">Cancel</button>
                <form method="POST" style="display: inline;" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="filename" id="deleteFilenameInput">
                    <button type="submit" name="delete_backup" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Backup
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Create backup button loading state
            const createBtn = document.getElementById('createBackupBtn');
            if (createBtn) {
                createBtn.closest('form').addEventListener('submit', function() {
                    createBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Backup...';
                    createBtn.disabled = true;
                });
            }
            
            // Auto-dismiss alerts
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');
            
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 300);
                }, 5000);
            }
            
            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.style.opacity = '0';
                    setTimeout(() => errorAlert.remove(), 300);
                }, 8000);
            }
        });
        
        function confirmDelete(filename) {
            document.getElementById('deleteFilename').textContent = filename;
            document.getElementById('deleteFilenameInput').value = filename;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal on overlay click
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeleteModal();
            }
        });
    </script>
    
    <style>
        .mb-24 {
            margin-bottom: 24px;
        }
        
        .mt-24 {
            margin-top: 24px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            background: var(--color-gray-50);
            border-radius: 8px;
        }
        
        .info-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--color-primary);
            color: white;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .info-content {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .info-label {
            font-size: 12px;
            color: var(--color-gray-500);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: var(--color-gray-800);
        }
        
        .info-value code {
            background: rgba(14, 165, 233, 0.1);
            color: #0EA5E9;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .file-icon {
            color: var(--color-primary);
            font-size: 18px;
        }
        
        .file-name {
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
        
        .btn-group {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-muted {
            color: var(--color-gray-500);
        }
        
        .text-success {
            color: var(--color-success);
        }
        
        .text-danger {
            color: var(--color-danger);
        }
        
        .recommendations-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .recommendations-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: var(--color-gray-50);
            border-radius: 8px;
            font-size: 14px;
        }
        
        .recommendations-list li i {
            font-size: 16px;
            flex-shrink: 0;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        
        .modal {
            background: white;
            border-radius: 12px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 24px;
            border-bottom: 1px solid var(--color-border);
        }
        
        .modal-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: var(--color-gray-500);
            cursor: pointer;
            padding: 4px;
            font-size: 18px;
        }
        
        .modal-close:hover {
            color: var(--color-gray-700);
        }
        
        .modal-body {
            padding: 24px;
        }
        
        .modal-body p {
            margin: 0 0 12px 0;
        }
        
        .modal-body p:last-child {
            margin-bottom: 0;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding: 16px 24px;
            background: var(--color-gray-50);
            border-top: 1px solid var(--color-border);
            border-radius: 0 0 12px 12px;
        }
        
        @media (max-width: 768px) {
            .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
        
        @media (max-width: 480px) {
            .grid-4 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
