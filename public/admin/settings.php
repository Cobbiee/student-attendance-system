<?php
/**
 * Settings - Admin Portal
 * SAKOLA-inspired modern UI design
 * Manage account settings, preferences, and two-factor authentication
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Settings';
$db = Database::getInstance();
$adminId = Auth::id();
$errors = [];
$success = false;
$successMessage = '';

// Get current user data
$user = Auth::user();

// Check if 2FA is currently enabled
$twoFactorEnabled = TwoFactor::isEnabled($adminId);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        // Handle password change
        if (isset($_POST['change_password'])) {
            $currentPassword = trim($_POST['current_password'] ?? '');
            $newPassword = trim($_POST['new_password'] ?? '');
            $confirmPassword = trim($_POST['confirm_password'] ?? '');

            if (empty($currentPassword)) {
                $errors[] = 'Please enter your current password.';
            }

            if (empty($newPassword)) {
                $errors[] = 'Please enter a new password.';
            } elseif (strlen($newPassword) < 8) {
                $errors[] = 'Password must be at least 8 characters long.';
            }

            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New passwords do not match.';
            }

            if (empty($errors)) {
                if (password_verify($currentPassword, $user['password'] ?? '')) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $db->execute(
                        "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?",
                        [$hashedPassword, $adminId]
                    );
                    Auth::logAction('update', 'users', $adminId, 'Changed password');
                    $successMessage = 'Password changed successfully!';
                    $success = true;
                } else {
                    $errors[] = 'Current password is incorrect.';
                }
            }
        }
        
        // Handle profile update
        if (isset($_POST['update_profile'])) {
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            }

            if (empty($errors)) {
                $existingUser = $db->fetchOne(
                    "SELECT user_id FROM users WHERE email = ? AND user_id != ?",
                    [$email, $adminId]
                );

                if ($existingUser) {
                    $errors[] = 'Email address is already in use.';
                } else {
                    $db->execute(
                        "UPDATE users SET email = ?, phone = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?",
                        [$email, $phone, $adminId]
                    );
                    Auth::logAction('update', 'users', $adminId, 'Updated profile information');
                    $successMessage = 'Profile updated successfully!';
                    $success = true;
                    $user = $db->fetchOne("SELECT * FROM users WHERE user_id = ?", [$adminId]);
                    $_SESSION['user'] = $user;
                }
            }
        }
        
        // Handle 2FA actions
        if (isset($_POST['action'])) {
            $action = $_POST['action'];
            
            if ($action === 'enable_setup') {
                $secret = TwoFactor::generateSecret();
                $backupCodes = TwoFactor::generateBackupCodes();
                
                $_SESSION['2fa_setup_secret'] = $secret;
                $_SESSION['2fa_setup_backup_codes'] = $backupCodes;
                $_SESSION['2fa_setup_step'] = 'verify';
                
                redirect('/admin/settings.php#two-factor');
                
            } elseif ($action === 'verify_enable') {
                $code = trim($_POST['code'] ?? '');
                $secret = $_SESSION['2fa_setup_secret'] ?? '';
                
                if (empty($code)) {
                    $errors[] = 'Please enter the verification code.';
                } elseif (!TwoFactor::verifyCode($secret, $code)) {
                    $errors[] = 'Invalid verification code. Please try again.';
                } else {
                    $backupCodes = $_SESSION['2fa_setup_backup_codes'] ?? [];
                    $hashedCodes = TwoFactor::hashBackupCodes($backupCodes);
                    
                    TwoFactor::enable($adminId, $secret, $hashedCodes);
                    
                    unset($_SESSION['2fa_setup_secret']);
                    unset($_SESSION['2fa_setup_step']);
                    
                    $_SESSION['success'] = 'Two-factor authentication has been enabled successfully!';
                    redirect('/admin/settings.php#two-factor');
                }
                
            } elseif ($action === 'disable') {
                $password = $_POST['disable_password'] ?? '';
                
                if (empty($password)) {
                    $errors[] = 'Please enter your password to disable 2FA.';
                } else {
                    if (password_verify($password, $user['password'] ?? '')) {
                        TwoFactor::disable($adminId);
                        $_SESSION['success'] = 'Two-factor authentication has been disabled.';
                        redirect('/admin/settings.php#two-factor');
                    } else {
                        $errors[] = 'Incorrect password.';
                    }
                }
                
            } elseif ($action === 'cancel_setup') {
                unset($_SESSION['2fa_setup_secret']);
                unset($_SESSION['2fa_setup_backup_codes']);
                unset($_SESSION['2fa_setup_step']);
                redirect('/admin/settings.php#two-factor');
            }
        }
    }
}

// Check if in 2FA setup process
$setupStep = $_SESSION['2fa_setup_step'] ?? null;
$setupSecret = $_SESSION['2fa_setup_secret'] ?? null;
$setupBackupCodes = $_SESSION['2fa_setup_backup_codes'] ?? [];

// Generate QR code URI if in setup
$qrCodeUri = null;
if ($setupStep === 'verify' && $setupSecret) {
    $qrCodeUri = TwoFactor::getQRCodeUri($user['email'] ?? '', $setupSecret);
}

// Check for session success message
if (isset($_SESSION['success'])) {
    $successMessage = $_SESSION['success'];
    $success = true;
}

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
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
                    <p class="page-subtitle">Manage your account settings and security preferences</p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" id="errorAlert">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success && $successMessage): ?>
                <div class="alert alert-success" id="successAlert">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($successMessage) ?></span>
                </div>
            <?php endif; ?>

            <!-- Main Settings Row -->
            <div class="settings-row">
                <!-- Profile Information - Left Column -->
                <div class="content-card settings-card-large">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-user"></i>
                            Profile Information
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="profileForm">
                            <?= csrf_field() ?>
                            
                            <!-- Profile Header -->
                            <div class="profile-header">
                                <div class="profile-avatar">
                                    <?= strtoupper(substr($user['full_name'] ?? 'A', 0, 1)) ?>
                                </div>
                                <div class="profile-info">
                                    <h3 class="profile-name"><?= htmlspecialchars($user['full_name'] ?? 'Administrator') ?></h3>
                                    <span class="badge badge-primary">Administrator</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="full_name">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" id="full_name" class="form-input" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" disabled>
                                <p class="form-helper">Contact system administrator to change your name</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="username">
                                    <i class="fas fa-id-badge"></i> Username
                                </label>
                                <input type="text" id="username" class="form-input" value="<?= htmlspecialchars($user['username'] ?? '') ?>" disabled>
                                <p class="form-helper">Username cannot be changed</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="email">
                                    <i class="fas fa-envelope"></i> Email Address *
                                </label>
                                <input type="email" id="email" name="email" class="form-input" 
                                       value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="phone">
                                    <i class="fas fa-phone"></i> Phone Number
                                </label>
                                <input type="tel" id="phone" name="phone" class="form-input" 
                                       value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="Optional">
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="update_profile" class="btn btn-primary" id="updateProfileBtn">
                                    <i class="fas fa-save"></i> Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password - Right Column -->
                <div class="content-card settings-card-small">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-lock"></i>
                            Change Password
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="passwordForm">
                            <?= csrf_field() ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <span>Password must be at least 8 characters long and should include a mix of letters, numbers, and symbols.</span>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="current_password">
                                    <i class="fas fa-key"></i> Current Password *
                                </label>
                                <input type="password" id="current_password" name="current_password" class="form-input" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="new_password">
                                    <i class="fas fa-lock"></i> New Password *
                                </label>
                                <input type="password" id="new_password" name="new_password" class="form-input" 
                                       minlength="8" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">
                                    <i class="fas fa-check-circle"></i> Confirm New Password *
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                                       minlength="8" required>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="change_password" class="btn btn-primary" id="changePasswordBtn">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Second Row: 2FA and Account Info -->
            <div class="settings-row">
                <!-- Two-Factor Authentication -->
                <div class="content-card settings-card-large" id="two-factor">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-shield-alt"></i>
                            Two-Factor Authentication
                        </h2>
                        <?php if ($twoFactorEnabled && $setupStep !== 'verify'): ?>
                            <span class="badge badge-success"><i class="fas fa-check"></i> Enabled</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($setupStep === 'verify'): ?>
                            <div class="setup-steps">
                                <div class="setup-step">
                                    <h3><span class="step-number">1</span> Install an Authenticator App</h3>
                                    <p>Download and install an authenticator app on your mobile device:</p>
                                    <ul class="app-list">
                                        <li><i class="fab fa-google"></i> Google Authenticator</li>
                                        <li><i class="fab fa-microsoft"></i> Microsoft Authenticator</li>
                                        <li><i class="fas fa-mobile-alt"></i> Authy</li>
                                    </ul>
                                </div>

                                <div class="setup-step">
                                    <h3><span class="step-number">2</span> Scan the QR Code</h3>
                                    <div class="qr-code-container">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($qrCodeUri ?? '') ?>" alt="QR Code">
                                    </div>
                                    <p class="manual-key"><strong>Manual Key:</strong> <code><?= htmlspecialchars($setupSecret ?? '') ?></code></p>
                                </div>

                                <div class="setup-step">
                                    <h3><span class="step-number">3</span> Save Backup Codes</h3>
                                    <div class="backup-codes">
                                        <?php foreach ($setupBackupCodes as $code): ?>
                                            <code><?= htmlspecialchars($code) ?></code>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="downloadBackupCodes()">
                                        <i class="fas fa-download"></i> Download Codes
                                    </button>
                                </div>

                                <div class="setup-step">
                                    <h3><span class="step-number">4</span> Verify and Enable</h3>
                                    <form method="POST" id="verifyForm">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="verify_enable">
                                        <div class="form-group">
                                            <input type="text" name="code" class="form-input verification-code" 
                                                   placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus>
                                        </div>
                                        <div class="form-actions-inline">
                                            <button type="submit" class="btn btn-success" id="verifyBtn">
                                                <i class="fas fa-check"></i> Verify
                                            </button>
                                            <button type="submit" name="action" value="cancel_setup" class="btn btn-secondary">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                        <?php elseif ($twoFactorEnabled): ?>
                            <div class="twofa-status twofa-enabled">
                                <div class="twofa-icon"><i class="fas fa-shield-alt"></i></div>
                                <div class="twofa-info">
                                    <h4>Two-Factor Authentication is Active</h4>
                                    <p>Your account is protected with 2FA.</p>
                                </div>
                            </div>
                            
                            <form method="POST" id="disableForm" onsubmit="return confirm('Disable 2FA?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="disable">
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-key"></i> Password to disable:</label>
                                    <input type="password" name="disable_password" class="form-input" required>
                                </div>
                                <button type="submit" class="btn btn-danger" id="disableBtn">
                                    <i class="fas fa-times-circle"></i> Disable 2FA
                                </button>
                            </form>

                        <?php else: ?>
                            <div class="twofa-status twofa-disabled">
                                <div class="twofa-icon"><i class="fas fa-exclamation-triangle"></i></div>
                                <div class="twofa-info">
                                    <h4>2FA Not Enabled</h4>
                                    <p>Add extra security to your account.</p>
                                </div>
                            </div>
                            
                            <div class="twofa-benefits">
                                <ul>
                                    <li><i class="fas fa-check"></i> Protects even if password is compromised</li>
                                    <li><i class="fas fa-check"></i> Prevents unauthorized access</li>
                                    <li><i class="fas fa-check"></i> Industry-standard security</li>
                                </ul>
                            </div>

                            <form method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="enable_setup">
                                <button type="submit" class="btn btn-primary" id="enableBtn">
                                    <i class="fas fa-shield-alt"></i> Enable 2FA
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Account Info & Quick Links -->
                <div class="content-card settings-card-small">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Account Information
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="info-list">
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-calendar-plus"></i> Created</span>
                                <span class="info-value"><?= date('M d, Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-clock"></i> Updated</span>
                                <span class="info-value"><?= ($user['updated_at'] ?? null) ? date('M d, Y', strtotime($user['updated_at'])) : 'Never' ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-shield-alt"></i> Status</span>
                                <span class="info-value"><span class="badge badge-success">Active</span></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-user-tag"></i> Role</span>
                                <span class="info-value"><span class="badge badge-primary">Administrator</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Settings -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-link"></i>
                        Quick Settings
                    </h2>
                </div>
                <div class="card-body">
                    <div class="quick-links">
                        <a href="/admin/email-settings.php" class="quick-link">
                            <i class="fas fa-envelope"></i>
                            <span>Email Settings</span>
                        </a>
                        <a href="/admin/backups.php" class="quick-link">
                            <i class="fas fa-database"></i>
                            <span>Database Backups</span>
                        </a>
                        <a href="/admin/attendance-rules.php" class="quick-link">
                            <i class="fas fa-sliders-h"></i>
                            <span>Attendance Rules</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../app/views/components/scripts.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss alerts
            ['successAlert', 'errorAlert'].forEach(function(id) {
                const el = document.getElementById(id);
                if (el) setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 4000);
            });
            
            // Form loading states
            const forms = [
                { form: 'profileForm', btn: 'updateProfileBtn', text: 'Updating...' },
                { form: 'passwordForm', btn: 'changePasswordBtn', text: 'Changing...' },
                { form: 'verifyForm', btn: 'verifyBtn', text: 'Verifying...' },
                { form: 'disableForm', btn: 'disableBtn', text: 'Disabling...' }
            ];
            
            forms.forEach(function(f) {
                const form = document.getElementById(f.form);
                const btn = document.getElementById(f.btn);
                if (form && btn) {
                    form.addEventListener('submit', function(e) {
                        if (f.form === 'passwordForm') {
                            if (document.getElementById('new_password').value !== document.getElementById('confirm_password').value) {
                                e.preventDefault();
                                alert('Passwords do not match!');
                                return;
                            }
                        }
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + f.text;
                        btn.disabled = true;
                    });
                }
            });
            
            // Scroll to 2FA section if hash present
            if (window.location.hash === '#two-factor') {
                document.getElementById('two-factor')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
        
        function downloadBackupCodes() {
            const codes = <?= json_encode($setupBackupCodes) ?>;
            const text = 'SAMS Backup Codes\n' + new Date().toLocaleString() + '\n\n' + codes.join('\n');
            const blob = new Blob([text], { type: 'text/plain' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'sams-backup-codes.txt';
            a.click();
        }
    </script>
    
    <style>
        /* Settings Layout */
        .settings-row {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .settings-card-large { grid-column: span 1; }
        .settings-card-small { grid-column: span 1; }
        
        /* Profile Header */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 24px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            margin-bottom: 24px;
        }
        
        .profile-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .profile-info { flex: 1; }
        .profile-name { 
            margin: 0 0 8px 0; 
            font-size: 20px; 
            font-weight: 600; 
            color: var(--color-text-primary);
        }
        
        /* Info List */
        .info-list { display: flex; flex-direction: column; gap: 16px; }
        .info-row { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: 12px 16px;
            background: var(--color-gray-50);
            border-radius: 8px;
        }
        .info-label { 
            font-size: 14px; 
            color: var(--color-text-secondary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-value { font-size: 14px; font-weight: 500; color: var(--color-text-primary); }
        
        /* Quick Links */
        .quick-links { display: flex; gap: 16px; flex-wrap: wrap; }
        .quick-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 24px;
            background: var(--color-gray-50);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            text-decoration: none;
            color: var(--color-text-primary);
            font-weight: 500;
            transition: all 0.2s;
        }
        .quick-link:hover {
            background: var(--color-primary-light);
            border-color: var(--color-primary);
            color: var(--color-primary);
        }
        .quick-link i { font-size: 18px; color: var(--color-primary); }
        
        /* 2FA Styles */
        .twofa-status {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .twofa-enabled { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); }
        .twofa-disabled { background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); }
        .twofa-icon { 
            width: 48px; height: 48px; 
            border-radius: 50%; 
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }
        .twofa-enabled .twofa-icon { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .twofa-disabled .twofa-icon { background: rgba(245, 158, 11, 0.2); color: #f59e0b; }
        .twofa-info h4 { margin: 0 0 4px 0; font-size: 16px; }
        .twofa-info p { margin: 0; font-size: 14px; color: var(--color-text-secondary); }
        
        .twofa-benefits ul { 
            list-style: none; padding: 0; margin: 0 0 20px 0;
            display: flex; flex-direction: column; gap: 8px;
        }
        .twofa-benefits li { 
            display: flex; align-items: center; gap: 10px;
            font-size: 14px; color: var(--color-text-secondary);
        }
        .twofa-benefits li i { color: var(--color-success); }
        
        /* Setup Steps */
        .setup-steps { display: flex; flex-direction: column; gap: 20px; }
        .setup-step { padding: 20px; border: 1px solid var(--color-border); border-radius: 10px; }
        .setup-step h3 { display: flex; align-items: center; gap: 12px; margin: 0 0 12px 0; font-size: 16px; }
        .step-number { 
            width: 28px; height: 28px; 
            background: var(--color-primary); color: white; 
            border-radius: 50%; 
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 600;
        }
        .setup-step p { margin: 0 0 12px 0; font-size: 14px; color: var(--color-text-secondary); }
        .app-list { list-style: none; padding: 0; margin: 0; }
        .app-list li { padding: 6px 0; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .app-list li i { width: 20px; color: var(--color-primary); }
        
        .qr-code-container { text-align: center; padding: 20px; background: var(--color-gray-50); border-radius: 10px; margin: 12px 0; }
        .qr-code-container img { max-width: 180px; border-radius: 8px; }
        .manual-key { text-align: center; font-size: 13px; color: var(--color-text-tertiary); }
        .manual-key code { padding: 4px 8px; background: var(--color-gray-100); border-radius: 4px; }
        
        .backup-codes { 
            display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); 
            gap: 8px; padding: 16px; background: var(--color-gray-50); 
            border-radius: 10px; margin: 12px 0;
        }
        .backup-codes code { 
            padding: 10px; background: white; border: 1px solid var(--color-border);
            border-radius: 6px; text-align: center; font-size: 13px;
        }
        
        .verification-code { 
            max-width: 180px; text-align: center; 
            font-size: 20px; letter-spacing: 6px; font-family: monospace;
        }
        .form-actions-inline { display: flex; gap: 12px; }
        
        .alert { transition: opacity 0.3s; }
        
        @media (max-width: 1024px) {
            .settings-row { grid-template-columns: 1fr; }
        }
        
        @media (max-width: 640px) {
            .profile-header { flex-direction: column; text-align: center; }
            .quick-links { flex-direction: column; }
            .form-actions-inline { flex-direction: column; }
            .backup-codes { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</body>
</html>
