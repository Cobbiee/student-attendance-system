<?php
/**
 * Email Settings Management
 * Configure SMTP and notification settings
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Email Settings';
$db = Database::getInstance();

$success = '';
$error = '';
$testResult = null;

// Load current config
$configFile = BASE_PATH . '/config/email.php';
$config = file_exists($configFile) ? require $configFile : [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // Test email
        if (isset($_POST['test_email'])) {
            $testAddress = trim($_POST['test_address'] ?? '');
            if (empty($testAddress) || !filter_var($testAddress, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address for testing.';
            } else {
                // Validate required SMTP fields
                $testHost = trim($_POST['host'] ?? '');
                $testUsername = trim($_POST['username'] ?? '');
                $testPassword = $_POST['password'] ?? '';
                $testFromAddress = trim($_POST['from_address'] ?? '');
                
                // Use existing password if not provided
                if (empty($testPassword) && !empty($config['password'])) {
                    $testPassword = $config['password'];
                }
                
                if (empty($testHost)) {
                    $error = 'SMTP Host is required to send test email.';
                } elseif (empty($testUsername)) {
                    $error = 'SMTP Username is required to send test email.';
                } elseif (empty($testPassword)) {
                    $error = 'SMTP Password is required to send test email.';
                } elseif (empty($testFromAddress)) {
                    $error = 'From Address is required to send test email.';
                } else {
                    // Backup current config file
                    $backupConfig = null;
                    if (file_exists($configFile)) {
                        $backupConfig = file_get_contents($configFile);
                    }
                    
                    // Create temporary test config with all required fields
                    $tempConfig = [
                        'enabled' => true,
                        'driver' => 'smtp',
                        'host' => $testHost,
                        'port' => (int)($_POST['port'] ?? 587),
                        'encryption' => $_POST['encryption'] ?? 'tls',
                        'username' => $testUsername,
                        'password' => $testPassword,
                        'from_address' => $testFromAddress,
                        'from_name' => trim($_POST['from_name'] ?? 'SAMS - Student Attendance'),
                        'reply_to' => trim($_POST['reply_to'] ?? ''),
                        'timeout' => 30,
                        'debug' => false,
                    ];
                    
                    // Write temp config
                    $configContent = "<?php\nreturn " . var_export($tempConfig, true) . ";\n";
                    if (file_put_contents($configFile, $configContent)) {
                        // CRITICAL: Reload the Email class configuration
                        Email::reloadConfig();
                        
                        // Try sending test email
                        if (Email::sendTestEmail($testAddress)) {
                            $testResult = ['success' => true, 'message' => "Test email sent successfully to {$testAddress}. Check your inbox!"];
                            Auth::logAction('export', 'email_settings', null, "Sent test email to {$testAddress}");
                            
                            // Keep the working config - don't restore backup
                            // Update local $config variable
                            $config = $tempConfig;
                        } else {
                            $testResult = ['success' => false, 'message' => 'Failed to send test email: ' . Email::getLastError()];
                            
                            // Restore original config on failure
                            if ($backupConfig !== null) {
                                file_put_contents($configFile, $backupConfig);
                                Email::reloadConfig();
                            }
                        }
                    } else {
                        $error = 'Failed to write test configuration. Please check file permissions.';
                    }
                }
            }
        }
        
        // Save settings
        if (isset($_POST['save_settings'])) {
            // Get password - use existing if not provided
            $newPassword = !empty($_POST['password']) ? $_POST['password'] : ($config['password'] ?? '');
            
            $newConfig = [
                'enabled' => isset($_POST['enabled']),
                'driver' => 'smtp',
                'host' => trim($_POST['host'] ?? ''),
                'port' => (int)($_POST['port'] ?? 587),
                'encryption' => $_POST['encryption'] ?? 'tls',
                'username' => trim($_POST['username'] ?? ''),
                'password' => $newPassword,
                'from_address' => trim($_POST['from_address'] ?? ''),
                'from_name' => trim($_POST['from_name'] ?? 'SAMS - Student Attendance'),
                'reply_to' => trim($_POST['reply_to'] ?? ''),
                'timeout' => 30,
                'debug' => isset($_POST['debug']),
                'notifications' => [
                    'attendance_reminders' => isset($_POST['attendance_reminders']),
                    'attendance_reminder_time' => $_POST['reminder_time'] ?? '09:00',
                    'draft_expiration_warnings' => isset($_POST['draft_expiration_warnings']),
                    'draft_warning_days_before' => (int)($_POST['draft_warning_days'] ?? 2),
                    'low_attendance_alerts' => isset($_POST['low_attendance_alerts']),
                    'low_attendance_threshold' => (int)($_POST['low_attendance_threshold'] ?? 75),
                    'welcome_emails' => isset($_POST['welcome_emails']),
                    'password_reset_emails' => isset($_POST['password_reset_emails']),
                ],
                'rate_limit' => 100,
                'queue' => [
                    'enabled' => false,
                    'driver' => 'database',
                    'retry_after' => 300,
                    'max_retries' => 3,
                ],
            ];
            
            $configContent = "<?php\n/**\n * Email Configuration\n * Auto-generated on " . date('Y-m-d H:i:s') . "\n */\n\nreturn " . var_export($newConfig, true) . ";\n";
            
            if (file_put_contents($configFile, $configContent)) {
                // Reload Email configuration
                Email::reloadConfig();
                
                $success = 'Email settings saved successfully.';
                $config = $newConfig;
                Auth::logAction('update', 'email_settings', null, 'Updated email configuration');
            } else {
                $error = 'Failed to save settings. Please check file permissions.';
            }
        }
    }
}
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
            
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title">
                        <i class="fas fa-envelope"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Configure email notifications and SMTP settings</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($testResult): ?>
                <div class="alert <?= $testResult['success'] ? 'alert-success' : 'alert-danger' ?>">
                    <i class="fas <?= $testResult['success'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                    <span><?= htmlspecialchars($testResult['message']) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="emailSettingsForm">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                
                <!-- SMTP Configuration -->
                <div class="content-card mb-24">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-server"></i>
                            SMTP Configuration
                        </h2>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enabled" <?= !empty($config['enabled']) ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                            <span class="toggle-label">Enable Email</span>
                        </label>
                    </div>
                    <div class="card-body">
                        <div class="grid-2 gap-24">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-globe"></i> SMTP Host
                                </label>
                                <input type="text" name="host" class="form-input" 
                                       value="<?= htmlspecialchars($config['host'] ?? 'smtp.gmail.com') ?>"
                                       placeholder="smtp.gmail.com">
                                <span class="form-hint">Gmail: smtp.gmail.com, Outlook: smtp.office365.com</span>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-plug"></i> Port
                                </label>
                                <select name="port" class="form-select">
                                    <option value="587" <?= ($config['port'] ?? 587) == 587 ? 'selected' : '' ?>>587 (TLS)</option>
                                    <option value="465" <?= ($config['port'] ?? 587) == 465 ? 'selected' : '' ?>>465 (SSL)</option>
                                    <option value="25" <?= ($config['port'] ?? 587) == 25 ? 'selected' : '' ?>>25 (No encryption)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> Encryption
                                </label>
                                <select name="encryption" class="form-select">
                                    <option value="tls" <?= ($config['encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                                    <option value="ssl" <?= ($config['encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                    <option value="none" <?= ($config['encryption'] ?? 'tls') === 'none' ? 'selected' : '' ?>>None</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Username
                                </label>
                                <input type="email" name="username" class="form-input" 
                                       value="<?= htmlspecialchars($config['username'] ?? '') ?>"
                                       placeholder="your-email@gmail.com">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-key"></i> Password / App Password
                                </label>
                                <input type="password" name="password" class="form-input" 
                                       placeholder="<?= !empty($config['password']) ? '••••••••' : 'Enter password' ?>">
                                <span class="form-hint">For Gmail, use an App Password instead of your regular password</span>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-at"></i> From Address
                                </label>
                                <input type="email" name="from_address" class="form-input" 
                                       value="<?= htmlspecialchars($config['from_address'] ?? '') ?>"
                                       placeholder="noreply@sams.edu">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-id-card"></i> From Name
                                </label>
                                <input type="text" name="from_name" class="form-input" 
                                       value="<?= htmlspecialchars($config['from_name'] ?? 'SAMS - Student Attendance') ?>"
                                       placeholder="SAMS - Student Attendance">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-reply"></i> Reply-To Address (Optional)
                                </label>
                                <input type="email" name="reply_to" class="form-input" 
                                       value="<?= htmlspecialchars($config['reply_to'] ?? '') ?>"
                                       placeholder="admin@sams.edu">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notification Settings -->
                <div class="content-card mb-24">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-bell"></i>
                            Notification Settings
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="notification-grid">
                            <div class="notification-item">
                                <div class="notification-info">
                                    <div class="notification-title">
                                        <i class="fas fa-clock"></i> Attendance Reminders
                                    </div>
                                    <p class="notification-desc">Send daily reminders to tutors with pending attendance</p>
                                </div>
                                <div class="notification-controls">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="attendance_reminders" 
                                               <?= !empty($config['notifications']['attendance_reminders']) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <input type="time" name="reminder_time" class="form-input form-input-sm"
                                           value="<?= htmlspecialchars($config['notifications']['attendance_reminder_time'] ?? '09:00') ?>">
                                </div>
                            </div>
                            
                            <div class="notification-item">
                                <div class="notification-info">
                                    <div class="notification-title">
                                        <i class="fas fa-exclamation-triangle"></i> Draft Expiration Warnings
                                    </div>
                                    <p class="notification-desc">Warn tutors before their draft attendance expires</p>
                                </div>
                                <div class="notification-controls">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="draft_expiration_warnings" 
                                               <?= !empty($config['notifications']['draft_expiration_warnings']) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" name="draft_warning_days" class="form-input form-input-sm" style="width: 60px;"
                                               value="<?= (int)($config['notifications']['draft_warning_days_before'] ?? 2) ?>" min="1" max="7">
                                        <span class="input-suffix">days before</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="notification-item">
                                <div class="notification-info">
                                    <div class="notification-title">
                                        <i class="fas fa-chart-line"></i> Low Attendance Alerts
                                    </div>
                                    <p class="notification-desc">Alert admins when student attendance falls below threshold</p>
                                </div>
                                <div class="notification-controls">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="low_attendance_alerts" 
                                               <?= !empty($config['notifications']['low_attendance_alerts']) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" name="low_attendance_threshold" class="form-input form-input-sm" style="width: 60px;"
                                               value="<?= (int)($config['notifications']['low_attendance_threshold'] ?? 75) ?>" min="50" max="100">
                                        <span class="input-suffix">%</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="notification-item">
                                <div class="notification-info">
                                    <div class="notification-title">
                                        <i class="fas fa-user-plus"></i> Welcome Emails
                                    </div>
                                    <p class="notification-desc">Send welcome emails to newly created users</p>
                                </div>
                                <div class="notification-controls">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="welcome_emails" 
                                               <?= !empty($config['notifications']['welcome_emails']) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="notification-item">
                                <div class="notification-info">
                                    <div class="notification-title">
                                        <i class="fas fa-key"></i> Password Reset Emails
                                    </div>
                                    <p class="notification-desc">Send password reset emails when requested</p>
                                </div>
                                <div class="notification-controls">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="password_reset_emails" 
                                               <?= !empty($config['notifications']['password_reset_emails']) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Email -->
                <div class="content-card mb-24">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-paper-plane"></i>
                            Test Email Configuration
                        </h2>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-16">Send a test email to verify your SMTP configuration is working correctly.</p>
                        <div class="flex-row gap-16">
                            <input type="email" name="test_address" class="form-input" style="max-width: 300px;"
                                   placeholder="recipient@example.com" value="<?= htmlspecialchars($_POST['test_address'] ?? '') ?>">
                            <button type="submit" name="test_email" class="btn btn-secondary">
                                <i class="fas fa-paper-plane"></i> Send Test Email
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="form-actions">
                    <button type="submit" name="save_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>
            </form>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <style>
        .mb-24 { margin-bottom: 24px; }
        .mb-16 { margin-bottom: 16px; }
        .gap-24 { gap: 24px; }
        .gap-16 { gap: 16px; }
        
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }
        
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
        
        .toggle-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .toggle-switch input { display: none; }
        
        .toggle-slider {
            width: 48px;
            height: 24px;
            background: var(--color-gray-300);
            border-radius: 24px;
            position: relative;
            transition: background 0.2s;
        }
        
        .toggle-slider::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: transform 0.2s;
        }
        
        .toggle-switch input:checked + .toggle-slider {
            background: var(--color-success);
        }
        
        .toggle-switch input:checked + .toggle-slider::before {
            transform: translateX(24px);
        }
        
        .toggle-label {
            font-size: 14px;
            font-weight: 500;
        }
        
        .notification-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .notification-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: var(--color-gray-50);
            border-radius: 8px;
            gap: 24px;
        }
        
        .notification-info { flex: 1; }
        
        .notification-title {
            font-weight: 600;
            color: var(--color-gray-800);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        
        .notification-title i {
            color: var(--color-primary);
        }
        
        .notification-desc {
            font-size: 13px;
            color: var(--color-gray-500);
            margin: 0;
        }
        
        .notification-controls {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .input-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .input-suffix {
            font-size: 13px;
            color: var(--color-gray-500);
            white-space: nowrap;
        }
        
        .form-input-sm {
            padding: 6px 10px;
            font-size: 13px;
        }
        
        .flex-row {
            display: flex;
            align-items: center;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            padding: 16px 0;
        }
        
        .form-hint {
            font-size: 12px;
            color: var(--color-gray-500);
            margin-top: 4px;
        }
        
        .text-muted {
            color: var(--color-gray-500);
        }
    </style>
</body>
</html>
