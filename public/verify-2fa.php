<?php
/**
 * Two-Factor Authentication Verification Page
 * Displayed after successful password authentication
 */

require_once __DIR__ . '/../app/bootstrap.php';

// Check if user has completed first authentication step
if (!isset($_SESSION['2fa_user_id'])) {
    redirect('/login.php');
}

$userId = $_SESSION['2fa_user_id'];
$email = $_SESSION['2fa_user_email'] ?? '';
$error = '';
$useBackupCode = isset($_GET['backup']);

// Handle 2FA verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $code = trim($_POST['code'] ?? '');
        
        if (empty($code)) {
            $error = 'Please enter the verification code.';
        } else {
            $verified = false;
            
            if ($useBackupCode) {
                // Verify backup code
                $hashedCodes = TwoFactor::getBackupCodes($userId);
                $index = TwoFactor::verifyBackupCode($hashedCodes, $code);
                
                if ($index !== false) {
                    // Remove used backup code
                    $updatedCodes = TwoFactor::removeBackupCode($hashedCodes, $index);
                    TwoFactor::updateBackupCodes($userId, $updatedCodes);
                    $verified = true;
                    
                    Auth::logAction('login', 'users', $userId, 'Logged in using backup code');
                }
            } else {
                // Verify TOTP code
                $secret = TwoFactor::getSecret($userId);
                $verified = TwoFactor::verifyCode($secret, $code);
            }
            
            if ($verified) {
                // Mark 2FA as verified
                TwoFactor::markVerified($userId);
                
                // Complete login process
                $db = Database::getInstance();
                $user = $db->fetchOne("SELECT * FROM users WHERE user_id = ?", [$userId]);
                
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['last_activity'] = time();
                
                // Clear 2FA session data
                unset($_SESSION['2fa_user_id']);
                unset($_SESSION['2fa_user_email']);
                
                // Update last login
                $db->execute("UPDATE users SET last_login = NOW() WHERE user_id = ?", [$userId]);
                
                // Log successful login
                if (!$useBackupCode) {
                    Auth::logAction('login', 'users', $userId, 'Logged in with 2FA');
                }
                
                // Redirect to dashboard
                $role = $user['role'];
                redirect($role === 'administrator' ? '/admin/dashboard.php' : '/tutor/dashboard.php');
            } else {
                $error = $useBackupCode 
                    ? 'Invalid backup code. Please try again.' 
                    : 'Invalid verification code. Please try again.';
            }
        }
    }
}

clearFlashData();
$pageTitle = 'Two-Factor Authentication';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../app/views/components/head.php'; ?>
    <style>
        :root {
            --verify-gradient: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
        }
        
        body {
            min-height: 100vh;
            display: flex;
            background: var(--color-gray-50);
            margin: 0;
            padding: 0;
        }
        
        .verify-container {
            display: flex;
            width: 100%;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
        }
        
        .verify-card {
            width: 100%;
            max-width: 440px;
            background: var(--color-white);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            padding: var(--space-48);
        }
        
        .verify-header {
            text-align: center;
            margin-bottom: var(--space-32);
        }
        
        .verify-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--space-24);
            background: var(--verify-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .verify-icon i {
            font-size: 40px;
            color: white;
        }
        
        .verify-title {
            font-family: var(--font-secondary);
            font-size: var(--font-size-24);
            font-weight: var(--font-weight-bold);
            color: var(--color-text-primary);
            margin-bottom: var(--space-8);
        }
        
        .verify-subtitle {
            font-size: var(--font-size-14);
            color: var(--color-text-secondary);
            line-height: 1.5;
        }
        
        .code-input {
            width: 100%;
            padding: var(--space-16);
            font-size: var(--font-size-18);
            text-align: center;
            letter-spacing: 8px;
            font-weight: var(--font-weight-semibold);
            font-family: monospace;
        }
        
        .verify-links {
            text-align: center;
            margin-top: var(--space-24);
            padding-top: var(--space-24);
            border-top: 1px solid var(--color-border);
        }
        
        .verify-links a {
            display: inline-block;
            color: var(--color-primary);
            text-decoration: none;
            font-size: var(--font-size-14);
            margin: 0 var(--space-8);
        }
        
        .verify-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <div class="verify-card">
            <div class="verify-header">
                <div class="verify-icon">
                    <i class="fas <?= $useBackupCode ? 'fa-key' : 'fa-shield-alt' ?>"></i>
                </div>
                <h1 class="verify-title"><?= $useBackupCode ? 'Backup Code' : 'Verification Code' ?></h1>
                <p class="verify-subtitle">
                    <?php if ($useBackupCode): ?>
                        Enter one of your backup codes to sign in.
                    <?php else: ?>
                        Enter the 6-digit code from your authenticator app.
                    <?php endif; ?>
                </p>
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

            <form method="POST" action="" id="verifyForm">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <input 
                        type="text" 
                        name="code" 
                        class="form-input code-input" 
                        placeholder="<?= $useBackupCode ? '########' : '000000' ?>" 
                        maxlength="<?= $useBackupCode ? '16' : '6' ?>" 
                        pattern="<?= $useBackupCode ? '[A-Z0-9]{8,16}' : '[0-9]{6}' ?>" 
                        required
                        autofocus
                        autocomplete="off"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" id="verifyBtn">
                    <span class="btn-content">
                        <i class="fas fa-check"></i> Verify
                    </span>
                    <span class="btn-loader" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Verifying...
                    </span>
                </button>
            </form>

            <div class="verify-links">
                <?php if ($useBackupCode): ?>
                    <a href="/verify-2fa.php">
                        <i class="fas fa-mobile-alt"></i> Use Authenticator App
                    </a>
                <?php else: ?>
                    <a href="/verify-2fa.php?backup">
                        <i class="fas fa-key"></i> Use Backup Code
                    </a>
                <?php endif; ?>
                <span style="color: var(--color-border);">|</span>
                <a href="/login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        // Add loading animation on form submit
        document.getElementById('verifyForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('verifyBtn');
            const btnContent = btn.querySelector('.btn-content');
            const btnLoader = btn.querySelector('.btn-loader');
            
            btnContent.style.display = 'none';
            btnLoader.style.display = 'flex';
            btn.disabled = true;
        });

        // Auto-format code input (uppercase for backup codes)
        const codeInput = document.querySelector('.code-input');
        if (<?= $useBackupCode ? 'true' : 'false' ?>) {
            codeInput.addEventListener('input', function(e) {
                this.value = this.value.toUpperCase();
            });
        }
    </script>
</body>
</html>
