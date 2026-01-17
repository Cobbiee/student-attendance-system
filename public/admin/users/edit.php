<?php
/**
 * Edit User
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$currentUser = Auth::user();
$userModel = new User();

// Get user ID from URL
$userId = $_GET['id'] ?? null;

if (!$userId) {
    $_SESSION['error'] = 'No user ID provided.';
    redirect('/admin/users.php');
}

// Get user data
$userData = $userModel->find($userId);

if (!$userData) {
    $_SESSION['error'] = 'User not found.';
    redirect('/admin/users.php');
}

$pageTitle = 'Edit User';
$errors = [];
$successMessage = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $status = $_POST['status'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($fullName)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (empty($role) || !in_array($role, ['administrator', 'tutor'])) {
            $errors[] = 'Please select a valid role.';
        }
        
        if (empty($status) || !in_array($status, ['active', 'inactive'])) {
            $errors[] = 'Please select a valid status.';
        }
        
        // Check if email is already used by another user
        if (empty($errors) && $email !== $userData['email']) {
            $existingUser = $userModel->findByEmail($email);
            if ($existingUser && $existingUser['user_id'] != $userId) {
                $errors[] = 'This email address is already used by another user.';
            }
        }
        
        // Password validation (only if changing password)
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 8) {
                $errors[] = 'Password must be at least 8 characters long.';
            } else {
                // Enhanced password complexity validation
                $hasUppercase = preg_match('/[A-Z]/', $newPassword);
                $hasLowercase = preg_match('/[a-z]/', $newPassword);
                $hasNumber = preg_match('/[0-9]/', $newPassword);
                $hasSpecial = preg_match('/[^A-Za-z0-9]/', $newPassword);
                
                if (!$hasUppercase) {
                    $errors[] = 'Password must contain at least one uppercase letter.';
                }
                if (!$hasLowercase) {
                    $errors[] = 'Password must contain at least one lowercase letter.';
                }
                if (!$hasNumber) {
                    $errors[] = 'Password must contain at least one number.';
                }
                if (!$hasSpecial) {
                    $errors[] = 'Password must contain at least one special character (!@#$%^&*()_+-=[]{}|;:,.<>?).';
                }
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Passwords do not match.';
            }
        }
        
        // Prevent admin from demoting themselves
        if ($userId == $currentUser['user_id'] && $role !== 'administrator') {
            $errors[] = 'You cannot change your own role from administrator.';
        }
        
        // Prevent admin from deactivating themselves
        if ($userId == $currentUser['user_id'] && $status !== 'active') {
            $errors[] = 'You cannot deactivate your own account.';
        }
        
        // Update user if no errors
        if (empty($errors)) {
            try {
                $updateData = [
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => $role,
                    'status' => $status
                ];
                
                // Only update password if provided
                if (!empty($newPassword)) {
                    $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
                }
                
                $userModel->update($userId, $updateData);
                
                Auth::logAction('update', 'users', $userId, "Updated user: $fullName");
                
                $_SESSION['success'] = "User '$fullName' has been updated successfully!";
                redirect('/admin/users.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to update user. Please try again.';
            }
        }
        
        // Update form data for display
        $userData['full_name'] = $fullName;
        $userData['email'] = $email;
        $userData['role'] = $role;
        $userData['status'] = $status;
    }
}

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
                        <a href="/admin/dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/admin/users.php">Users</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Edit</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-user-edit"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Modify user details for <?= htmlspecialchars($userData['full_name']) ?></p>
                </div>
                <div class="page-header-actions">
                    <a href="/admin/users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <div class="alert-content">
                        <strong>Please fix the following errors:</strong>
                        <ul style="margin: 8px 0 0 16px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-layout">
                <!-- User Form Card -->
                <div class="content-card">
                    <div class="card-header">
                        <span><i class="fas fa-user"></i> User Information</span>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="editUserForm" novalidate>
                            <?= csrf_field() ?>
                            
                            <!-- Basic Information Section -->
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-id-card"></i> Basic Information
                                </h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="full_name">Full Name</label>
                                        <input type="text" 
                                               id="full_name" 
                                               name="full_name" 
                                               class="form-input" 
                                               value="<?= htmlspecialchars($userData['full_name']) ?>" 
                                               placeholder="Enter user's full name"
                                               required>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="email">Email Address</label>
                                        <input type="email" 
                                               id="email" 
                                               name="email" 
                                               class="form-input" 
                                               value="<?= htmlspecialchars($userData['email']) ?>" 
                                               placeholder="user@example.com"
                                               required>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label required" for="role">User Role</label>
                                        <select id="role" name="role" class="form-select" required
                                                <?= ($userId == $currentUser['user_id']) ? 'disabled' : '' ?>>
                                            <option value="administrator" <?= $userData['role'] === 'administrator' ? 'selected' : '' ?>>
                                                Administrator
                                            </option>
                                            <option value="tutor" <?= $userData['role'] === 'tutor' ? 'selected' : '' ?>>
                                                Tutor
                                            </option>
                                        </select>
                                        <?php if ($userId == $currentUser['user_id']): ?>
                                            <input type="hidden" name="role" value="<?= htmlspecialchars($userData['role']) ?>">
                                            <p class="form-helper text-warning">
                                                <i class="fas fa-info-circle"></i> You cannot change your own role.
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label required" for="status">Account Status</label>
                                        <select id="status" name="status" class="form-select" required
                                                <?= ($userId == $currentUser['user_id']) ? 'disabled' : '' ?>>
                                            <option value="active" <?= $userData['status'] === 'active' ? 'selected' : '' ?>>
                                                Active
                                            </option>
                                            <option value="inactive" <?= $userData['status'] === 'inactive' ? 'selected' : '' ?>>
                                                Inactive
                                            </option>
                                        </select>
                                        <?php if ($userId == $currentUser['user_id']): ?>
                                            <input type="hidden" name="status" value="<?= htmlspecialchars($userData['status']) ?>">
                                            <p class="form-helper text-warning">
                                                <i class="fas fa-info-circle"></i> You cannot deactivate your own account.
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Password Section -->
                            <div class="form-section">
                                <h3 class="form-section-title">
                                    <i class="fas fa-key"></i> Change Password
                                    <span class="badge badge-info" style="margin-left: 8px; font-size: 11px;">Optional</span>
                                </h3>
                                <p class="form-section-desc">Leave blank to keep the current password.</p>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label" for="new_password">New Password</label>
                                        <div class="input-group icon-right">
                                            <input type="password" 
                                                   id="new_password" 
                                                   name="new_password" 
                                                   class="form-input" 
                                                   placeholder="Enter new password"
                                                   minlength="8">
                                            <button type="button" class="input-icon" onclick="togglePassword('new_password', this)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <p class="form-helper">Minimum 8 characters if changing</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                                        <div class="input-group icon-right">
                                            <input type="password" 
                                                   id="confirm_password" 
                                                   name="confirm_password" 
                                                   class="form-input" 
                                                   placeholder="Confirm new password"
                                                   minlength="8">
                                            <button type="button" class="input-icon" onclick="togglePassword('confirm_password', this)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="/admin/users.php" class="btn btn-ghost btn-lg">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User Info Sidebar -->
                <div class="sidebar-cards">
                    <!-- User Stats Card -->
                    <div class="content-card">
                        <div class="card-header">
                            <span><i class="fas fa-chart-bar"></i> User Statistics</span>
                        </div>
                        <div class="card-body">
                            <div class="user-stats">
                                <div class="stat-item">
                                    <div class="stat-label">User ID</div>
                                    <div class="stat-value">#<?= $userData['user_id'] ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Created</div>
                                    <div class="stat-value"><?= formatDateTime($userData['created_at'] ?? date('Y-m-d'), 'M d, Y') ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Last Login</div>
                                    <div class="stat-value">
                                        <?= $userData['last_login'] ? formatDateTime($userData['last_login'], 'M d, Y H:i') : 'Never' ?>
                                    </div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label">Current Status</div>
                                    <div class="stat-value">
                                        <span class="badge <?= $userData['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                                            <?= strtoupper($userData['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($userId != $currentUser['user_id']): ?>
                    <!-- Danger Zone Card -->
                    <div class="content-card card-danger">
                        <div class="card-header">
                            <span><i class="fas fa-exclamation-triangle"></i> Danger Zone</span>
                        </div>
                        <div class="card-body">
                            <p class="danger-text">Once deleted, this user cannot be recovered. All associated data will be permanently removed.</p>
                            <a href="/admin/users/delete.php?id=<?= $userId ?>" 
                               class="btn btn-danger btn-block"
                               onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete User
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../../app/views/components/scripts.php'; ?>
    <script>
        // Toggle password visibility
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Form validation
        document.getElementById('editUserForm')?.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match. Please check and try again.');
                document.getElementById('confirm_password').focus();
            }
        });
    </script>

    <style>
        /* Page-specific styles */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
            margin-bottom: var(--space-8);
        }
        
        .breadcrumb a {
            color: var(--color-text-secondary);
            text-decoration: none;
            transition: color var(--duration-fast);
        }
        
        .breadcrumb a:hover {
            color: var(--color-primary);
        }
        
        .breadcrumb i {
            font-size: 10px;
            color: var(--color-text-disabled);
        }

        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: var(--space-24);
            align-items: start;
        }
        
        @media (max-width: 1024px) {
            .grid-layout {
                grid-template-columns: 1fr;
            }
        }

        .sidebar-cards {
            display: flex;
            flex-direction: column;
            gap: var(--space-20);
        }

        .user-stats {
            display: flex;
            flex-direction: column;
            gap: var(--space-16);
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: var(--space-12);
            border-bottom: 1px solid var(--color-border-light);
        }
        
        .stat-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .stat-label {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }
        
        .stat-value {
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-semibold);
            color: var(--color-text-primary);
        }

        .card-danger {
            border-color: var(--color-error-light);
        }
        
        .card-danger .card-header {
            background: var(--color-error-light);
            color: var(--color-error);
        }
        
        .danger-text {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
            margin-bottom: var(--space-16);
            line-height: 1.6;
        }

        .form-section-desc {
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
            margin-top: var(--space-4);
            margin-bottom: var(--space-16);
        }

        .text-warning {
            color: var(--color-warning-dark) !important;
        }
        
        .input-group .input-icon {
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
        }
        
        .input-group .input-icon:hover {
            color: var(--color-primary);
        }
    </style>
</body>
</html>
