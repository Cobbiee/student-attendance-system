<?php
/**
 * Authentication Helper
 * Handles user authentication and authorization
 */

class Auth {
    
    /**
     * Check if user is authenticated
     */
    public static function check() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Get current authenticated user ID
     */
    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current authenticated user role (Primary Role)
     * Maintains backward compatibility
     */
    public static function role() {
        return $_SESSION['user_role'] ?? null;
    }

    /**
     * Get all assigned roles
     */
    public static function roles() {
        return $_SESSION['user_roles'] ?? [];
    }

    /**
     * Check if user has a specific permission
     */
    public static function hasPermission($code) {
        // Administrators have all permissions implicitly
        if (self::isAdmin()) {
            return true;
        }
        $permissions = $_SESSION['permissions'] ?? [];
        return in_array($code, $permissions);
    }

    /**
     * Require a specific permission
     */
    public static function requirePermission($code) {
        self::requireAuth();
        if (!self::hasPermission($code)) {
            header('Location: /unauthorized.php');
            exit;
        }
    }
    
    /**
     * Get current authenticated user data
     */
    public static function user() {
        if (!self::check()) {
            return null;
        }
        
        $db = Database::getInstance();
        return $db->fetchOne(
            "SELECT user_id, email, full_name, role, status FROM users WHERE user_id = ?",
            [self::id()]
        );
    }
    
    /**
     * Check if user is administrator
     */
    public static function isAdmin() {
        // Check both legacy single role and new role array
        $role = self::role();
        $roles = self::roles();
        return $role === 'administrator' || in_array('administrator', $roles);
    }
    
    /**
     * Check if user is tutor
     */
    public static function isTutor() {
        $role = self::role();
        $roles = self::roles();
        return $role === 'tutor' || in_array('tutor', $roles);
    }
    
    /**
     * Check if account is locked out
     */
    public static function isLockedOut($email = null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db = Database::getInstance();
        
        $attempt = $db->fetchOne(
            "SELECT * FROM login_attempts WHERE ip_address = ?", 
            [$ip]
        );
        
        if (!$attempt) {
            return false;
        }
        
        // Check if currently locked
        if ($attempt['locked_until'] && strtotime($attempt['locked_until']) > time()) {
            return true;
        }
        
        // If lock expired but record exists, we don't need to do anything here
        // The count will be reset on successful login or incremented on failure
        return false;
    }
    
    /**
     * Get remaining lockout time in seconds
     */
    public static function getLockoutTime($email = null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db = Database::getInstance();
        
        $attempt = $db->fetchOne(
            "SELECT * FROM login_attempts WHERE ip_address = ?", 
            [$ip]
        );
        
        if (!$attempt || !$attempt['locked_until']) {
            return 0;
        }
        
        $remaining = strtotime($attempt['locked_until']) - time();
        return max(0, $remaining);
    }
    
    /**
     * Record failed login attempt
     */
    private static function recordFailedAttempt($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db = Database::getInstance();
        $config = require __DIR__ . '/../../config/app.php';
        $maxAttempts = $config['lockout_attempts'] ?? 5;
        $lockoutDuration = ($config['lockout_duration'] ?? 15) * 60;
        
        $attempt = $db->fetchOne("SELECT * FROM login_attempts WHERE ip_address = ?", [$ip]);
        
        if ($attempt) {
            $newCount = $attempt['attempt_count'] + 1;
            $lockedUntil = null;
            
            // Check if we should lock
            if ($newCount >= $maxAttempts) {
                $lockedUntil = date('Y-m-d H:i:s', time() + $lockoutDuration);
                
                // Log lockout event
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
                $db->execute(
                    "INSERT INTO system_logs (user_id, action_type, entity_type, entity_id, action_description, ip_address, user_agent) 
                     VALUES (NULL, 'account_lockout', 'users', NULL, ?, ?, ?)",
                    ["Account locked due to multiple failed login attempts. Email: {$email}", $ip, $userAgent]
                );
            }
            
            $db->execute(
                "UPDATE login_attempts SET attempt_count = ?, last_attempt_at = NOW(), locked_until = ? WHERE ip_address = ?",
                [$newCount, $lockedUntil, $ip]
            );
        } else {
            $db->execute(
                "INSERT INTO login_attempts (ip_address, attempt_count, last_attempt_at) VALUES (?, 1, NOW())",
                [$ip]
            );
        }
    }
    
    /**
     * Clear login attempts on successful login
     */
    private static function clearLoginAttempts($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db = Database::getInstance();
        
        // Reset count and lock status, but keep record to track last attempt if needed
        // Or we can just delete the row. Deleting is cleaner for "active" attempts.
        $db->execute("DELETE FROM login_attempts WHERE ip_address = ?", [$ip]);
    }
    
    /**
     * Attempt to log in a user
     */
    public static function attempt($email, $password) {
        // Check if account is locked out
        if (self::isLockedOut($email)) {
            $remainingTime = self::getLockoutTime($email);
            $minutes = ceil($remainingTime / 60);
            return [
                'success' => false,
                'locked' => true,
                'message' => "Account temporarily locked. Please try again in {$minutes} minute(s)."
            ];
        }
        
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE email = ? AND status = 'active'",
            [$email]
        );
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Clear any previous failed attempts
            self::clearLoginAttempts($email);
            
            // Check if user requires 2FA verification
            if (TwoFactor::isEnabled($user['user_id'])) {
                // Store user info in session for 2FA verification step
                $_SESSION['2fa_user_id'] = $user['user_id'];
                $_SESSION['2fa_user_email'] = $user['email'];
                
                return [
                    'success' => true,
                    'locked' => false,
                    'requires_2fa' => true
                ];
            }
            
            $_SESSION['user_id'] = $user['user_id'];
            
            // --- RBAC: Load Roles ---
            $roles = $db->fetchAll(
                "SELECT r.name FROM roles r 
                 JOIN user_roles ur ON r.role_id = ur.role_id 
                 WHERE ur.user_id = ?", 
                [$user['user_id']]
            );
            $_SESSION['user_roles'] = array_column($roles, 'name');

            // --- RBAC: Load Permissions ---
            $permissions = $db->fetchAll(
                "SELECT DISTINCT p.code FROM permissions p 
                 JOIN role_permissions rp ON p.permission_id = rp.permission_id 
                 JOIN user_roles ur ON rp.role_id = ur.role_id 
                 WHERE ur.user_id = ?",
                [$user['user_id']]
            );
            $_SESSION['permissions'] = array_column($permissions, 'code');

            // Legacy Role Support
            if (in_array('administrator', $_SESSION['user_roles'])) {
                $_SESSION['user_role'] = 'administrator';
            } elseif (in_array('tutor', $_SESSION['user_roles'])) {
                $_SESSION['user_role'] = 'tutor';
            } else {
                 $_SESSION['user_role'] = $user['role'];
            }

            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['last_activity'] = time();
            
            // Update last login time
            $db->execute(
                "UPDATE users SET last_login = NOW() WHERE user_id = ?",
                [$user['user_id']]
            );
            
            // Log login action
            self::logAction('login', 'users', $user['user_id'], 'User logged in');
            
            // Check if 2FA is required for Administrators (Enforced)
            if (self::isAdmin() && !TwoFactor::isEnabled($user['user_id'])) {
                return [
                    'success' => true,
                    'locked' => false,
                    'requires_2fa' => false,
                    'requires_2fa_setup' => true
                ];
            }
            
            return ['success' => true, 'locked' => false, 'requires_2fa' => false];
        }
        
        // Record failed attempt
        self::recordFailedAttempt($email);
        
        // Log failed login attempt
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $db->execute(
            "INSERT INTO system_logs (user_id, action_type, entity_type, entity_id, action_description, ip_address, user_agent) 
             VALUES (NULL, 'failed_login', 'users', NULL, ?, ?, ?)",
            ["Failed login attempt for email: {$email}", $ipAddress, $userAgent]
        );
        
        $config = require __DIR__ . '/../../config/app.php';
        $maxAttempts = $config['lockout_attempts'] ?? 5;
        $currentAttempts = $_SESSION['login_attempts'][$email]['count'] ?? 0;
        $remainingAttempts = max(0, $maxAttempts - $currentAttempts);
        
        return [
            'success' => false,
            'locked' => false,
            'remaining_attempts' => $remainingAttempts,
            'message' => $remainingAttempts > 0 
                ? "Invalid email or password. {$remainingAttempts} attempt(s) remaining."
                : "Invalid email or password."
        ];
    }
    
    /**
     * Log out the current user
     */
    public static function logout() {
        if (self::check()) {
            self::logAction('logout', 'users', self::id(), 'User logged out');
        }
        
        // Clear 2FA verification status
        TwoFactor::clearVerification();
        
        session_destroy();
        session_start();
        self::regenerateCsrfToken();
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Regenerate CSRF token
     */
    public static function regenerateCsrfToken() {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Check session timeout
     */
    public static function checkSessionTimeout() {
        $config = require __DIR__ . '/../../config/app.php';
        $timeout = $config['session_lifetime'] * 60; // Convert to seconds
        
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
            self::logout();
            return false;
        }
        
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    /**
     * Log user action to system logs
     */
    public static function logAction($actionType, $entityType, $entityId = null, $description = '') {
        $db = Database::getInstance();
        $userId = self::id();
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $db->execute(
            "INSERT INTO system_logs (user_id, action_type, entity_type, entity_id, action_description, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$userId, $actionType, $entityType, $entityId, $description, $ipAddress, $userAgent]
        );
    }
    
    /**
     * Require authentication
     */
    public static function requireAuth() {
        if (!self::check() || !self::checkSessionTimeout()) {
            header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }
    
    /**
     * Require administrator role
     */
    public static function requireAdmin() {
        self::requireAuth();
        if (!self::isAdmin()) {
            header('Location: /unauthorized.php');
            exit;
        }
    }
    
    /**
     * Require tutor role
     */
    public static function requireTutor() {
        self::requireAuth();
        if (!self::isTutor()) {
            header('Location: /unauthorized.php');
            exit;
        }
    }
}
