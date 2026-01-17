<?php
/**
 * Attendance Rules Management
 * Configure system-wide attendance rules and thresholds
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../app/bootstrap.php';

// Require admin authentication
Auth::requireAdmin();

$pageTitle = 'Attendance Rules';
$errors = [];
$success = false;

$db = Database::getInstance();

// Get current attendance rule
$currentRule = $db->fetchOne("SELECT * FROM attendance_rules WHERE rule_id = 1");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'update';
        
        if ($action === 'reset') {
            // Reset to default values
            try {
                if ($currentRule) {
                    $db->execute(
                        "UPDATE attendance_rules 
                         SET minimum_attendance_percentage = 75.00, 
                             absent_threshold_days = 5, 
                             late_threshold_count = 10, 
                             lock_period_hours = 24, 
                             notification_enabled = TRUE,
                             updated_at = CURRENT_TIMESTAMP
                         WHERE rule_id = 1"
                    );
                } else {
                    $db->execute(
                        "INSERT INTO attendance_rules 
                         (minimum_attendance_percentage, absent_threshold_days, late_threshold_count, lock_period_hours, notification_enabled) 
                         VALUES (75.00, 5, 10, 24, TRUE)"
                    );
                }

                Auth::logAction('reset', 'attendance_rules', 1, 'Reset attendance rules to default values');
                $_SESSION['success'] = 'Attendance rules reset to default values!';
                $success = true;
                $currentRule = $db->fetchOne("SELECT * FROM attendance_rules WHERE rule_id = 1");
            } catch (Exception $e) {
                $errors[] = 'Failed to reset attendance rules. Please try again.';
                error_log("Error resetting attendance rules: " . $e->getMessage());
            }
        } else {
            // Validate inputs
            $minimumAttendancePercentage = trim($_POST['minimum_attendance_percentage'] ?? '');
            $absentThresholdDays = trim($_POST['absent_threshold_days'] ?? '');
            $lateThresholdCount = trim($_POST['late_threshold_count'] ?? '');
            $lockPeriodHours = trim($_POST['lock_period_hours'] ?? '');
            $notificationEnabled = isset($_POST['notification_enabled']) ? true : false;

            if ($minimumAttendancePercentage === '' || !is_numeric($minimumAttendancePercentage) || $minimumAttendancePercentage < 0 || $minimumAttendancePercentage > 100) {
                $errors[] = 'Minimum attendance percentage must be between 0 and 100.';
            }

            if ($absentThresholdDays === '' || !is_numeric($absentThresholdDays) || $absentThresholdDays < 1) {
                $errors[] = 'Absent threshold days must be at least 1.';
            }

            if ($lateThresholdCount === '' || !is_numeric($lateThresholdCount) || $lateThresholdCount < 1) {
                $errors[] = 'Late threshold count must be at least 1.';
            }

            if ($lockPeriodHours === '' || !is_numeric($lockPeriodHours) || $lockPeriodHours < 0) {
                $errors[] = 'Lock period hours must be 0 or greater.';
            }

            // If no errors, update the rules
            if (empty($errors)) {
                try {
                    if ($currentRule) {
                        // Update existing rule
                        $db->execute(
                            "UPDATE attendance_rules 
                             SET minimum_attendance_percentage = ?, 
                                 absent_threshold_days = ?, 
                                 late_threshold_count = ?, 
                                 lock_period_hours = ?, 
                                 notification_enabled = ?,
                                 updated_at = CURRENT_TIMESTAMP
                             WHERE rule_id = 1",
                            [$minimumAttendancePercentage, $absentThresholdDays, $lateThresholdCount, $lockPeriodHours, $notificationEnabled]
                        );
                    } else {
                        // Insert new rule
                        $db->execute(
                            "INSERT INTO attendance_rules 
                             (minimum_attendance_percentage, absent_threshold_days, late_threshold_count, lock_period_hours, notification_enabled) 
                             VALUES (?, ?, ?, ?, ?)",
                            [$minimumAttendancePercentage, $absentThresholdDays, $lateThresholdCount, $lockPeriodHours, $notificationEnabled]
                        );
                    }

                    Auth::logAction('update', 'attendance_rules', 1, 'Updated attendance rules configuration');
                    $_SESSION['success'] = 'Attendance rules updated successfully!';
                    $success = true;

                    // Refresh current rule
                    $currentRule = $db->fetchOne("SELECT * FROM attendance_rules WHERE rule_id = 1");
                } catch (Exception $e) {
                    $errors[] = 'Failed to update attendance rules. Please try again.';
                    error_log("Error updating attendance rules: " . $e->getMessage());
                }
            }
        }
    }
}

$successMessage = $_SESSION['success'] ?? null;
unset($_SESSION['success']);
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
                        <i class="fas fa-cog"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Configure system-wide attendance rules and thresholds</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" id="errorAlert">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

            <?php if ($successMessage): ?>
                <div class="alert alert-success" id="successAlert">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="alert-content"><?= htmlspecialchars($successMessage) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

            <div class="content-grid">
                    <!-- Configuration Form -->
                    <div class="content-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <i class="fas fa-sliders-h"></i>
                                Rule Configuration
                            </h2>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                <input type="hidden" name="action" value="reset">
                                <button type="submit" class="btn btn-ghost btn-sm" onclick="return confirm('Reset all rules to default values?');" title="Reset to Defaults">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </form>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info" style="margin-bottom: var(--space-24);">
                                <span class="alert-icon"><i class="fas fa-info-circle"></i></span>
                                <div class="alert-content">Configure the attendance rules that will apply across the entire system. These rules determine compliance thresholds, notification triggers, and editing restrictions.</div>
                            </div>

                            <form method="POST" action="" id="rulesForm">
                                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                <input type="hidden" name="action" value="update">

                                <div class="form-section">
                                    <h3 class="form-section-title"><i class="fas fa-percentage"></i> Compliance Requirements</h3>
                                    
                                    <div class="form-group">
                                        <label class="form-label required" for="minimum_attendance_percentage">
                                            Minimum Attendance Percentage
                                        </label>
                                        <div class="input-with-addon">
                                            <input type="number" id="minimum_attendance_percentage" 
                                                   name="minimum_attendance_percentage" class="form-input" 
                                                   value="<?= htmlspecialchars($currentRule['minimum_attendance_percentage'] ?? '75') ?>" 
                                                   required min="0" max="100" step="0.1">
                                            <span class="input-addon">%</span>
                                        </div>
                                        <p class="form-helper">Students must maintain at least this percentage of attendance to be compliant. Default is 75%.</p>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h3 class="form-section-title"><i class="fas fa-bell"></i> Alert Thresholds</h3>
                                    
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label class="form-label required" for="absent_threshold_days">
                                                Consecutive Absent Days
                                            </label>
                                            <div class="input-with-addon">
                                                <input type="number" id="absent_threshold_days" 
                                                       name="absent_threshold_days" class="form-input" 
                                                       value="<?= htmlspecialchars($currentRule['absent_threshold_days'] ?? '5') ?>" 
                                                       required min="1" step="1">
                                                <span class="input-addon">days</span>
                                            </div>
                                            <p class="form-helper">Alert after this many consecutive absent days.</p>
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label required" for="late_threshold_count">
                                                Late Threshold Count
                                            </label>
                                            <div class="input-with-addon">
                                                <input type="number" id="late_threshold_count" 
                                                       name="late_threshold_count" class="form-input" 
                                                       value="<?= htmlspecialchars($currentRule['late_threshold_count'] ?? '10') ?>" 
                                                       required min="1" step="1">
                                                <span class="input-addon">times</span>
                                            </div>
                                            <p class="form-helper">Alert after this many late arrivals.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h3 class="form-section-title"><i class="fas fa-lock"></i> Record Management</h3>
                                    
                                    <div class="form-group">
                                        <label class="form-label required" for="lock_period_hours">
                                            Lock Period
                                        </label>
                                        <div class="input-with-addon">
                                            <input type="number" id="lock_period_hours" 
                                                   name="lock_period_hours" class="form-input" 
                                                   value="<?= htmlspecialchars($currentRule['lock_period_hours'] ?? '24') ?>" 
                                                   required min="0" step="1">
                                            <span class="input-addon">hours</span>
                                        </div>
                                        <p class="form-helper">Records become locked and uneditable after this period. Set to 0 to disable locking. Default is 24 hours.</p>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h3 class="form-section-title"><i class="fas fa-envelope"></i> Notifications</h3>
                                    
                                    <div class="form-group">
                                        <label class="form-checkbox-group">
                                            <input type="checkbox" id="notification_enabled" 
                                                   name="notification_enabled" value="1" class="form-checkbox"
                                                   <?= ($currentRule['notification_enabled'] ?? true) ? 'checked' : '' ?>>
                                            <span class="form-checkbox-label">Enable Attendance Notifications</span>
                                        </label>
                                        <p class="form-helper">When enabled, the system will trigger notifications when students exceed absence/late thresholds or fall below the minimum attendance percentage.</p>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary" id="saveBtn">
                                        <i class="fas fa-save"></i> Save Rules
                                    </button>
                                    <a href="/admin/dashboard.php" class="btn btn-ghost">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Current Rules Summary -->
                    <?php if ($currentRule): ?>
                    <div class="content-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <i class="fas fa-clipboard-list"></i>
                                Current Configuration
                            </h2>
                        </div>
                        <div class="card-body">
                            <div class="summary-grid">
                                <div class="summary-card">
                                    <div class="summary-icon summary-icon-primary">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                    <div class="summary-content">
                                        <span class="summary-value"><?= htmlspecialchars($currentRule['minimum_attendance_percentage']) ?>%</span>
                                        <span class="summary-label">Minimum Attendance</span>
                                    </div>
                                </div>
                                <div class="summary-card">
                                    <div class="summary-icon summary-icon-warning">
                                        <i class="fas fa-user-times"></i>
                                    </div>
                                    <div class="summary-content">
                                        <span class="summary-value"><?= htmlspecialchars($currentRule['absent_threshold_days']) ?> days</span>
                                        <span class="summary-label">Absent Alert Threshold</span>
                                    </div>
                                </div>
                                <div class="summary-card">
                                    <div class="summary-icon summary-icon-info">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="summary-content">
                                        <span class="summary-value"><?= htmlspecialchars($currentRule['late_threshold_count']) ?> times</span>
                                        <span class="summary-label">Late Alert Threshold</span>
                                    </div>
                                </div>
                                <div class="summary-card">
                                    <div class="summary-icon summary-icon-secondary">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <div class="summary-content">
                                        <span class="summary-value"><?= htmlspecialchars($currentRule['lock_period_hours']) ?> hours</span>
                                        <span class="summary-label">Record Lock Period</span>
                                    </div>
                                </div>
                            </div>

                            <div class="summary-footer">
                                <div class="summary-meta">
                                    <span class="badge <?= $currentRule['notification_enabled'] ? 'badge-success' : 'badge-cancelled' ?>">
                                        <i class="fas fa-<?= $currentRule['notification_enabled'] ? 'bell' : 'bell-slash' ?>"></i>
                                        Notifications: <?= $currentRule['notification_enabled'] ? 'Enabled' : 'Disabled' ?>
                                    </span>
                                </div>
                                <div class="summary-meta">
                                    <i class="fas fa-history"></i>
                                    Last updated: <?= $currentRule['updated_at'] ? date('M d, Y H:i', strtotime($currentRule['updated_at'])) : 'Never' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        // Form submission with loading state
        document.getElementById('rulesForm')?.addEventListener('submit', function(e) {
            const btn = document.getElementById('saveBtn');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                btn.disabled = true;
            }
        });

        // Auto-dismiss alerts faster
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 150);
            }, 4000);
        });

        // Real-time validation feedback
        const inputs = document.querySelectorAll('.form-input[type="number"]');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const min = parseFloat(this.min);
                const max = parseFloat(this.max) || Infinity;
                const value = parseFloat(this.value);
                
                if (isNaN(value) || value < min || value > max) {
                    this.classList.add('error');
                } else {
                    this.classList.remove('error');
                }
            });
        });
    </script>
    
    <style>
        /* Page-specific styles for attendance rules */
        .content-grid {
            display: grid;
            gap: var(--space-24);
        }

        .form-section {
            margin-bottom: var(--space-24);
            padding-bottom: var(--space-24);
            border-bottom: 1px solid var(--color-border-light);
        }

        .form-section:last-of-type {
            border-bottom: none;
            margin-bottom: var(--space-16);
        }

        .form-section-title {
            font-size: var(--font-size-16);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-16);
            display: flex;
            align-items: center;
            gap: var(--space-10);
        }

        .form-section-title i {
            color: var(--color-primary);
        }

        .input-with-addon {
            display: flex;
            align-items: center;
        }

        .input-with-addon .form-input {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            flex: 1;
        }

        .input-addon {
            padding: var(--space-12) var(--space-16);
            background: var(--color-gray-100);
            border: 1px solid var(--color-border-light);
            border-left: none;
            border-radius: 0 var(--radius-lg) var(--radius-lg) 0;
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            font-weight: var(--font-weight-medium);
            height: 44px;
            display: flex;
            align-items: center;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-16);
            margin-bottom: var(--space-20);
        }

        @media (max-width: 640px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: var(--space-16);
            padding: var(--space-16);
            background: var(--color-gray-50);
            border-radius: var(--radius-lg);
            border: 1px solid var(--color-border-light);
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-20);
            flex-shrink: 0;
        }

        .summary-icon-primary {
            background: var(--color-primary-pale);
            color: var(--color-primary);
        }

        .summary-icon-warning {
            background: var(--color-warning-light);
            color: var(--color-warning-dark);
        }

        .summary-icon-info {
            background: var(--color-info-light);
            color: var(--color-info-dark);
        }

        .summary-icon-secondary {
            background: var(--color-gray-200);
            color: var(--color-gray-600);
        }

        .summary-content {
            display: flex;
            flex-direction: column;
        }

        .summary-value {
            font-size: var(--font-size-20);
            font-weight: var(--font-weight-bold);
            color: var(--color-text-primary);
        }

        .summary-label {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .summary-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: var(--space-16);
            border-top: 1px solid var(--color-border-light);
            flex-wrap: wrap;
            gap: var(--space-12);
        }

        .summary-meta {
            display: flex;
            align-items: center;
            gap: var(--space-6);
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }

        .summary-meta .badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-6);
        }

        .form-input.error {
            border-color: var(--color-error);
            background-color: var(--color-error-light);
        }
    </style>
</body>
</html>
