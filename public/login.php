<?php
/**
 * Login Page
 * SAKOLA-inspired split-screen design with gradient illustration
 */

require_once __DIR__ . '/../app/bootstrap.php';

// If already logged in, redirect to dashboard
if (Auth::check()) {
    $role = Auth::role();
    redirect($role === 'administrator' ? '/admin/dashboard.php' : '/tutor/dashboard.php');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        // Check for account lockout
        if (Auth::isLockedOut($email)) {
            $remainingTime = Auth::getLockoutTime($email);
            $minutes = ceil($remainingTime / 60);
            $error = "Account temporarily locked due to multiple failed login attempts. Please try again in {$minutes} minute(s).";
        } else {
            // Attempt login
            $result = Auth::attempt($email, $password);
            
            if ($result['success']) {
                // Check if 2FA is required
                if ($result['requires_2fa']) {
                    redirect('/verify-2fa.php');
                } elseif ($result['requires_2fa_setup'] ?? false) {
                    $_SESSION['success'] = "Security Alert: Two-Factor Authentication is required for administrators. Please set it up now.";
                    redirect('/admin/settings.php#two-factor');
                } else {
                    $role = Auth::role();
                    redirect($role === 'administrator' ? '/admin/dashboard.php' : '/tutor/dashboard.php');
                }
            } else {
                $error = $result['message'];
            }
        }
    }
}

clearFlashData();
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../app/views/components/head.php'; ?>
    <style>
        :root {
            --login-gradient: linear-gradient(135deg, #6366F1 0%, #8B5CF6 50%, #EC4899 100%);
        }
        
        body {
            min-height: 100vh;
            display: flex;
            background: var(--color-gray-50);
            margin: 0;
            padding: 0;
        }
        
        .login-container {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        
        /* Left Panel - Illustration */
        .login-illustration {
            flex: 1;
            background: var(--login-gradient);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: var(--space-48);
            position: relative;
            overflow: hidden;
        }
        
        .login-illustration::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'%3E%3Ccircle cx='300' cy='100' r='120' fill='rgba(255,255,255,0.1)'/%3E%3Ccircle cx='100' cy='300' r='80' fill='rgba(255,255,255,0.08)'/%3E%3Ccircle cx='350' cy='350' r='60' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat center center;
            background-size: cover;
            pointer-events: none;
        }
        
        .illustration-content {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 500px;
        }
        
        .illustration-icon {
            width: 180px;
            height: 180px;
            margin: 0 auto var(--space-32);
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-2xl);
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }
        
        .illustration-icon img {
            width: 120px;
            height: 120px;
            object-fit: contain;
        }
        
        .illustration-icon i {
            font-size: 80px;
            color: white;
        }
        
        .illustration-title {
            font-family: var(--font-secondary);
            font-size: var(--font-size-36);
            font-weight: var(--font-weight-bold);
            color: var(--color-white);
            margin-bottom: var(--space-16);
            line-height: 1.2;
        }
        
        .illustration-subtitle {
            font-size: var(--font-size-16);
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.6;
        }
        
        .illustration-features {
            display: flex;
            justify-content: center;
            gap: var(--space-32);
            margin-top: var(--space-48);
        }
        
        .feature-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--space-8);
        }
        
        .feature-icon {
            width: 56px;
            height: 56px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .feature-label {
            font-size: var(--font-size-13);
            color: rgba(255, 255, 255, 0.9);
            font-weight: var(--font-weight-medium);
        }
        
        /* Right Panel - Login Form */
        .login-form-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-48);
            background: var(--color-white);
        }
        
        .login-form-container {
            width: 100%;
            max-width: 420px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: var(--space-40);
        }
        
        .login-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--space-20);
            display: block;
        }
        
        .login-title {
            font-family: var(--font-secondary);
            font-size: var(--font-size-28);
            font-weight: var(--font-weight-bold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }
        
        .login-subtitle {
            font-size: var(--font-size-15);
            color: var(--color-text-secondary);
        }
        
        .login-form {
            margin-bottom: var(--space-24);
        }
        
        .form-group {
            margin-bottom: var(--space-20);
        }
        
        .form-label {
            display: block;
            font-size: var(--font-size-14);
            font-weight: var(--font-weight-medium);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }
        
        .form-label.required::after {
            content: ' *';
            color: var(--color-error);
        }
        
        .form-input {
            width: 100%;
            padding: var(--space-12) var(--space-16);
            font-family: var(--font-primary);
            font-size: var(--font-size-14);
            color: var(--color-text-primary);
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            transition: all var(--duration-fast) var(--ease-out);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px var(--color-primary-pale);
        }
        
        .form-input::placeholder {
            color: var(--color-text-tertiary);
        }
        
        .password-group {
            position: relative;
        }
        
        .password-toggle-btn {
            position: absolute;
            right: var(--space-16);
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--color-text-tertiary);
            font-size: var(--font-size-16);
            padding: var(--space-4);
            transition: color var(--duration-fast) var(--ease-out);
        }
        
        .password-toggle-btn:hover {
            color: var(--color-primary);
        }
        
        /* Login button inherits from SAKOLA .btn and .btn-primary classes */
        .btn-login {
            width: 100%;
            /* Override only necessary login-specific styles */
        }
        
        .btn-login:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-content,
        .btn-loader {
            display: flex;
            align-items: center;
            gap: var(--space-8);
        }
        
        .btn-loader {
            display: none;
        }
        
        /* Alert styles are inherited from sakola-theme.css */
        .alert {
            margin-bottom: var(--space-24);
        }
        
        .login-footer {
            text-align: center;
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border);
            font-size: var(--font-size-13);
            color: var(--color-text-tertiary);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .login-illustration {
                display: none;
            }
            
            .login-form-panel {
                flex: 1;
            }
        }
        
        @media (max-width: 640px) {
            .login-form-panel {
                padding: var(--space-24);
            }
            
            .login-title {
                font-size: var(--font-size-24);
            }
            
            .login-logo {
                width: 64px;
                height: 64px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Panel - Illustration -->
        <div class="login-illustration">
            <div class="illustration-content">
                <div class="illustration-icon">
                    <img src="/assets/images/logo.png" alt="SAMS Logo" 
                         onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-graduation-cap\'></i>';">
                </div>
                <h1 class="illustration-title">Student Attendance<br>Management System</h1>
                <p class="illustration-subtitle">
                    Efficiently track and manage student attendance with our modern, 
                    user-friendly platform designed for educational institutions.
                </p>
                <div class="illustration-features">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <span class="feature-label">Easy Tracking</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <span class="feature-label">Analytics</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <span class="feature-label">Management</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Panel - Login Form -->
        <div class="login-form-panel">
            <div class="login-form-container">
                <div class="login-header">
                    <img src="/assets/images/logo.png" alt="SAMS Logo" class="login-logo" 
                         onerror="this.onerror=null; this.src='/assets/images/logo.svg';">
                    <h2 class="login-title">Welcome Back</h2>
                    <p class="login-subtitle">Sign in to your account to continue</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span class="alert-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </span>
                        <div class="alert-content">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login.php" id="loginForm" class="login-form" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            placeholder="Enter your email"
                            required
                            autofocus
                            autocomplete="email"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label required">Password</label>
                        <div class="password-group">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-input" 
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="password-toggle-btn" onclick="togglePassword()" aria-label="Toggle password visibility">
                                <i id="toggleIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-login" id="loginBtn">
                        <span class="btn-content">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </span>
                        <span class="btn-loader">
                            <i class="fas fa-spinner fa-spin"></i> Signing in...
                        </span>
                    </button>
                </form>

                <div class="login-footer">
                    &copy; <?= date('Y') ?> Nursing and Midwifery Training College
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }

        // Add loading animation on form submit
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const btnContent = btn.querySelector('.btn-content');
            const btnLoader = btn.querySelector('.btn-loader');
            
            btnContent.style.display = 'none';
            btnLoader.style.display = 'flex';
            btn.disabled = true;
        });
    </script>
</body>
</html>
