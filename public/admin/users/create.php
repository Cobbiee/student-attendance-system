<?php
/**
 * Create New User
 * DocBridge-inspired modern UI design
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

Auth::requireAdmin();

$pageTitle = 'Create User';
$errors = [];
$formData = [
    'email' => '',
    'full_name' => '',
    'role' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $formData['email'] = sanitize($_POST['email'] ?? '');
        $formData['full_name'] = sanitize($_POST['full_name'] ?? '');
        $formData['role'] = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($formData['full_name'])) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($formData['email'])) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (empty($formData['role']) || !in_array($formData['role'], ['administrator', 'tutor'])) {
            $errors[] = 'Please select a valid role.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } else {
            // Enhanced password complexity validation
            $hasUppercase = preg_match('/[A-Z]/', $password);
            $hasLowercase = preg_match('/[a-z]/', $password);
            $hasNumber = preg_match('/[0-9]/', $password);
            $hasSpecial = preg_match('/[^A-Za-z0-9]/', $password);
            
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
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        
        // Check if email already exists
        if (empty($errors)) {
            $userModel = new User();
            if ($userModel->findByEmail($formData['email'])) {
                $errors[] = 'This email address is already registered.';
            }
        }
        
        // Create user if no errors
        if (empty($errors)) {
            try {
                $userModel = new User();
                $userId = $userModel->createUser([
                    'email' => $formData['email'],
                    'full_name' => $formData['full_name'],
                    'role' => $formData['role'],
                    'password' => $password,
                    'status' => 'active'
                ]);
                
                Auth::logAction('create', 'users', $userId, "Created new {$formData['role']} user: {$formData['full_name']}");
                
                $_SESSION['success'] = "User '{$formData['full_name']}' has been created successfully!";
                redirect('/admin/users.php');
            } catch (Exception $e) {
                $errors[] = 'Failed to create user. Please try again.';
            }
        }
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
                        <span>Create</span>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-user-plus"></i>
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="page-subtitle">Add a new administrator or tutor to the system</p>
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

            <!-- User Form Card -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-user"></i> User Information</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="createUserForm" novalidate>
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
                                           value="<?= htmlspecialchars($formData['full_name']) ?>" 
                                           placeholder="Enter user's full name"
                                           required
                                           autofocus>
                                    <p class="form-helper">Enter the complete name as it should appear in the system</p>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="email">Email Address</label>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           class="form-input" 
                                           value="<?= htmlspecialchars($formData['email']) ?>" 
                                           placeholder="user@example.com"
                                           required>
                                    <p class="form-helper">This will be used for login and notifications</p>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label required" for="role">User Role</label>
                                <select id="role" name="role" class="form-select" required>
                                    <option value="">Select a role...</option>
                                    <option value="administrator" <?= $formData['role'] === 'administrator' ? 'selected' : '' ?>>
                                        Administrator
                                    </option>
                                    <option value="tutor" <?= $formData['role'] === 'tutor' ? 'selected' : '' ?>>
                                        Tutor
                                    </option>
                                </select>
                                <p class="form-helper">
                                    <strong>Administrator:</strong> Full system access including user management, reports, and settings<br>
                                    <strong>Tutor:</strong> Can only mark and manage attendance for assigned courses
                                </p>
                            </div>
                        </div>

                        <!-- Security Section -->
                        <div class="form-section">
                            <h3 class="form-section-title">
                                <i class="fas fa-shield-alt"></i> Security Credentials
                            </h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required" for="password">Password</label>
                                    <div class="input-group icon-right">
                                        <input type="password" 
                                               id="password" 
                                               name="password" 
                                               class="form-input" 
                                               placeholder="Enter a secure password"
                                               minlength="8"
                                               required>
                                        <button type="button" class="input-icon" onclick="togglePassword('password', this)" title="Show password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <p class="form-helper">Minimum 8 characters with at least one uppercase, one lowercase, one number, and one special character.</p>
                                </div>

                                <div class="form-group">
                                    <label class="form-label required" for="confirm_password">Confirm Password</label>
                                    <div class="input-group icon-right">
                                        <input type="password" 
                                               id="confirm_password" 
                                               name="confirm_password" 
                                               class="form-input" 
                                               placeholder="Re-enter the password"
                                               minlength="8"
                                               required>
                                        <button type="button" class="input-icon" onclick="togglePassword('confirm_password', this)" title="Show password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <p class="form-helper">Must match the password entered above</p>
                                </div>
                            </div>
                            
                            <!-- Password Strength Indicator -->
                            <div class="password-strength" id="passwordStrength" style="display: none;">
                                <div class="password-strength-bar">
                                    <div class="password-strength-fill" id="strengthFill"></div>
                                </div>
                                <span class="password-strength-text" id="strengthText">Password strength</span>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus"></i> Create User
                            </button>
                            <a href="/admin/users.php" class="btn btn-ghost btn-lg">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Role Information Card -->
            <div class="content-card">
                <div class="card-header">
                    <span><i class="fas fa-info-circle"></i> Role Permissions</span>
                </div>
                <div class="card-body">
                    <div class="grid-2">
                        <div class="info-box info-box-error">
                            <div class="info-box-icon"><i class="fas fa-user-shield"></i></div>
                            <div class="info-box-content">
                                <h4>Administrator</h4>
                                <ul class="info-list">
                                    <li><i class="fas fa-check"></i> Manage all system users</li>
                                    <li><i class="fas fa-check"></i> Create and manage courses</li>
                                    <li><i class="fas fa-check"></i> View all attendance reports</li>
                                    <li><i class="fas fa-check"></i> Configure system settings</li>
                                    <li><i class="fas fa-check"></i> Access audit logs</li>
                                </ul>
                            </div>
                        </div>
                        <div class="info-box info-box-info">
                            <div class="info-box-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                            <div class="info-box-content">
                                <h4>Tutor</h4>
                                <ul class="info-list">
                                    <li><i class="fas fa-check"></i> Mark attendance for assigned courses</li>
                                    <li><i class="fas fa-check"></i> Edit recent attendance records</li>
                                    <li><i class="fas fa-check"></i> View attendance history</li>
                                    <li><i class="fas fa-minus"></i> Cannot manage users or courses</li>
                                    <li><i class="fas fa-minus"></i> Limited report access</li>
                                </ul>
                            </div>
                        </div>
                    </div>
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

        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthIndicator = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');

        passwordInput?.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length > 0) {
                strengthIndicator.style.display = 'block';
                
                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;

                const colors = ['#EF4444', '#F59E0B', '#F59E0B', '#10B981', '#10B981'];
                const texts = ['Weak', 'Fair', 'Fair', 'Strong', 'Very Strong'];
                const widths = ['20%', '40%', '60%', '80%', '100%'];
                
                const level = Math.min(strength, 4);
                strengthFill.style.width = widths[level];
                strengthFill.style.backgroundColor = colors[level];
                strengthText.textContent = texts[level];
                strengthText.style.color = colors[level];
            } else {
                strengthIndicator.style.display = 'none';
            }
        });

        // Form validation
        document.getElementById('createUserForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match. Please check and try again.');
                document.getElementById('confirm_password').focus();
            }
        });
    </script>

    <style>
        /* Additional styles for this page */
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
        
        .password-strength {
            margin-top: var(--space-8);
        }
        
        .password-strength-bar {
            height: 4px;
            background: var(--color-gray-200);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-bottom: var(--space-4);
        }
        
        .password-strength-fill {
            height: 100%;
            width: 0;
            transition: all var(--duration-normal);
            border-radius: var(--radius-full);
        }
        
        .password-strength-text {
            font-size: var(--font-size-12);
            font-weight: var(--font-weight-medium);
        }

        .info-list {
            list-style: none;
            padding: 0;
            margin: var(--space-12) 0 0 0;
        }
        
        .info-list li {
            display: flex;
            align-items: center;
            gap: var(--space-8);
            padding: var(--space-6) 0;
            font-size: var(--font-size-13);
            color: var(--color-text-secondary);
        }
        
        .info-list li i {
            width: 16px;
            text-align: center;
        }
        
        .info-list li i.fa-check {
            color: var(--color-success);
        }
        
        .info-list li i.fa-minus {
            color: var(--color-text-disabled);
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

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--space-24);
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
