<?php
/**
 * Settings - Tutor Portal
 * SAKOLA-inspired modern UI design
 * Manage account settings and preferences
 */

require_once __DIR__ . '/../../app/bootstrap.php';

Auth::requireTutor();

$pageTitle = 'Settings';
$db = Database::getInstance();
$tutorId = Auth::id();
$errors = [];
$success = false;
$successMessage = '';

// Get current user data
$user = Auth::user();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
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
                    [$hashedPassword, $tutorId]
                );
                Auth::logAction('update', 'users', $tutorId, 'Changed password');
                $successMessage = 'Password changed successfully!';
                $success = true;
            } else {
                $errors[] = 'Current password is incorrect.';
            }
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($errors)) {
            $existingUser = $db->fetchOne(
                "SELECT user_id FROM users WHERE email = ? AND user_id != ?",
                [$email, $tutorId]
            );

            if ($existingUser) {
                $errors[] = 'Email address is already in use.';
            } else {
                $db->execute(
                    "UPDATE users SET email = ?, phone = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?",
                    [$email, $phone, $tutorId]
                );
                Auth::logAction('update', 'users', $tutorId, 'Updated profile information');
                $successMessage = 'Profile updated successfully!';
                $success = true;
                $user = $db->fetchOne("SELECT * FROM users WHERE user_id = ?", [$tutorId]);
                $_SESSION['user'] = $user;
            }
        }
    }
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
        <?php include __DIR__ . '/../../app/views/components/tutor-sidebar.php'; ?>
        
        <main class="main-content">
            <?php include __DIR__ . '/../../app/views/components/top-navbar.php'; ?>
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
                    <p class="page-subtitle">Manage your account settings and preferences</p>
                </div>
                <div class="page-header-actions">
                    <a href="/tutor/dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" id="errorAlert">
                    <i class="fas fa-exclamation-circle"></i>
                    <div class="alert-content">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success && $successMessage): ?>
                <div class="alert alert-success" id="successAlert">
                    <i class="fas fa-check-circle"></i>
                    <span class="alert-content"><?= htmlspecialchars($successMessage) ?></span>
                </div>
            <?php endif; ?>

            <!-- Main Settings Row -->
            <div class="settings-row">
                <!-- Profile Information - Left Column -->
                <div class="content-card">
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
                                    <?= strtoupper(substr($user['full_name'] ?? 'T', 0, 1)) ?>
                                </div>
                                <div class="profile-info">
                                    <h3 class="profile-name"><?= htmlspecialchars($user['full_name'] ?? 'Tutor') ?></h3>
                                    <span class="badge badge-primary">Tutor</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="full_name">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" id="full_name" class="form-input" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" disabled>
                                <p class="form-hint">Contact administrator to change your name</p>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="username">
                                    <i class="fas fa-id-badge"></i> Username
                                </label>
                                <input type="text" id="username" class="form-input" value="<?= htmlspecialchars($user['username'] ?? '') ?>" disabled>
                                <p class="form-hint">Username cannot be changed</p>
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
                <div class="content-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-lock"></i>
                            Change Password
                        </h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="passwordForm">
                            <?= csrf_field() ?>
                            <div class="alert alert-info password-info-alert">
                                <i class="fas fa-info-circle"></i>
                                <span class="alert-content">Password must be at least 8 characters long and should include a mix of letters, numbers, and symbols.</span>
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

            <!-- Account Information -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Account Information
                    </h2>
                </div>
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-calendar-plus"></i> Account Created</span>
                            <span class="info-value"><?= date('M d, Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-clock"></i> Last Updated</span>
                            <span class="info-value"><?= ($user['updated_at'] ?? null) ? date('M d, Y H:i', strtotime($user['updated_at'])) : 'Never' ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-shield-alt"></i> Account Status</span>
                            <span class="info-value"><span class="badge badge-success">Active</span></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-user-tag"></i> Role</span>
                            <span class="info-value"><span class="badge badge-primary">Tutor</span></span>
                        </div>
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
                if (el) {
                    setTimeout(function() { 
                        el.style.opacity = '0'; 
                        setTimeout(function() { el.remove(); }, 300); 
                    }, 4000);
                }
            });
            
            // Profile form submission
            const profileForm = document.getElementById('profileForm');
            const updateProfileBtn = document.getElementById('updateProfileBtn');
            if (profileForm && updateProfileBtn) {
                profileForm.addEventListener('submit', function() {
                    updateProfileBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                    updateProfileBtn.disabled = true;
                });
            }
            
            // Password form submission
            const passwordForm = document.getElementById('passwordForm');
            const changePasswordBtn = document.getElementById('changePasswordBtn');
            if (passwordForm && changePasswordBtn) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('Passwords do not match!');
                        return;
                    }
                    
                    changePasswordBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing...';
                    changePasswordBtn.disabled = true;
                });
            }
        });
    </script>
    
    <style>
        /* Settings Layout - Two Column Grid */
        .settings-row {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: var(--space-24, 24px);
            margin-bottom: var(--space-24, 24px);
            align-items: start;
        }
        
        /* Profile Header Section */
        .profile-header {
            display: flex;
            align-items: center;
            gap: var(--space-20, 20px);
            padding: var(--space-24, 24px);
            background: linear-gradient(135deg, var(--color-gray-50, #f8fafc) 0%, var(--color-gray-100, #f1f5f9) 100%);
            border-radius: var(--radius-xl, 12px);
            margin-bottom: var(--space-24, 24px);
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
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-name { 
            margin: 0 0 8px 0; 
            font-size: var(--font-size-20, 20px); 
            font-weight: var(--font-weight-semibold, 600); 
            color: var(--color-text-primary, #1f2937);
        }
        
        /* Form Label with Icons */
        .form-label i {
            margin-right: 6px;
            color: var(--color-text-tertiary, #9ca3af);
            width: 16px;
        }
        
        /* Form Actions */
        .form-actions {
            margin-top: var(--space-24, 24px);
            padding-top: var(--space-16, 16px);
            border-top: 1px solid var(--color-border, #e5e7eb);
        }
        
        /* Password Info Alert */
        .password-info-alert {
            margin-bottom: var(--space-24, 24px);
        }
        
        /* Info Grid for Account Information */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-16, 16px);
        }
        
        .info-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: var(--space-16, 16px);
            background: var(--color-gray-50, #f8fafc);
            border-radius: var(--radius-lg, 10px);
            border: 1px solid var(--color-border, #e5e7eb);
        }
        
        .info-label { 
            font-size: var(--font-size-14, 14px); 
            color: var(--color-text-secondary, #6b7280);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-label i {
            color: var(--color-primary, #0ea5e9);
        }
        
        .info-value { 
            font-size: var(--font-size-14, 14px); 
            font-weight: var(--font-weight-medium, 500); 
            color: var(--color-text-primary, #1f2937); 
        }
        
        /* Alert Transition */
        .alert { 
            transition: opacity 0.3s ease; 
        }
        
        /* Disabled Input Styling */
        .form-input:disabled {
            background-color: var(--color-gray-50, #f8fafc);
            color: var(--color-text-secondary, #6b7280);
            cursor: not-allowed;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .settings-row { 
                grid-template-columns: 1fr; 
            }
        }
        
        @media (max-width: 768px) {
            .info-grid { 
                grid-template-columns: 1fr; 
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }
        
        @media (max-width: 640px) {
            .profile-header { 
                flex-direction: column; 
                text-align: center; 
            }
            
            .profile-avatar {
                margin: 0 auto;
            }
            
            .profile-info {
                text-align: center;
            }
        }
    </style>
</body>
</html>
