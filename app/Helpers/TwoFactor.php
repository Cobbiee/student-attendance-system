<?php
/**
 * Two-Factor Authentication Helper
 * Handles TOTP generation, verification, and backup codes
 */

use OTPHP\TOTP;

class TwoFactor {
    
    /**
     * Generate a new TOTP secret
     */
    public static function generateSecret() {
        $totp = TOTP::create();
        return $totp->getSecret();
    }
    
    /**
     * Generate QR code provisioning URI
     */
    public static function getQRCodeUri($email, $secret) {
        $config = require __DIR__ . '/../../config/app.php';
        $issuer = $config['name'] ?? 'SAMS';
        
        $totp = TOTP::create($secret);
        $totp->setLabel($email);
        $totp->setIssuer($issuer);
        
        return $totp->getProvisioningUri();
    }
    
    /**
     * Verify TOTP code
     */
    public static function verifyCode($secret, $code) {
        if (empty($secret) || empty($code)) {
            return false;
        }
        
        $totp = TOTP::create($secret);
        
        // Allow 1 time step (30 seconds) before and after for clock skew
        return $totp->verify($code, null, 1);
    }
    
    /**
     * Generate backup codes
     * Returns array of 8 random backup codes
     */
    public static function generateBackupCodes() {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }
        return $codes;
    }
    
    /**
     * Hash backup codes for storage
     */
    public static function hashBackupCodes($codes) {
        $hashed = [];
        foreach ($codes as $code) {
            $hashed[] = password_hash($code, PASSWORD_BCRYPT);
        }
        return json_encode($hashed);
    }
    
    /**
     * Verify backup code
     */
    public static function verifyBackupCode($hashedCodes, $code) {
        if (empty($hashedCodes) || empty($code)) {
            return false;
        }
        
        $codes = json_decode($hashedCodes, true);
        if (!is_array($codes)) {
            return false;
        }
        
        foreach ($codes as $index => $hashedCode) {
            if (password_verify($code, $hashedCode)) {
                return $index; // Return index to allow removal
            }
        }
        
        return false;
    }
    
    /**
     * Remove used backup code
     */
    public static function removeBackupCode($hashedCodes, $index) {
        $codes = json_decode($hashedCodes, true);
        if (!is_array($codes) || !isset($codes[$index])) {
            return $hashedCodes;
        }
        
        unset($codes[$index]);
        $codes = array_values($codes); // Re-index array
        
        return json_encode($codes);
    }
    
    /**
     * Check if user has 2FA enabled
     */
    public static function isEnabled($userId) {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT two_factor_enabled FROM users WHERE user_id = ?",
            [$userId]
        );
        
        return $user && (bool)$user['two_factor_enabled'];
    }
    
    /**
     * Enable 2FA for user
     */
    public static function enable($userId, $secret, $backupCodes) {
        $db = Database::getInstance();
        
        $result = $db->execute(
            "UPDATE users 
             SET two_factor_enabled = TRUE, 
                 two_factor_secret = ?, 
                 two_factor_backup_codes = ? 
             WHERE user_id = ?",
            [$secret, $backupCodes, $userId]
        );
        
        Auth::logAction('update', 'users', $userId, '2FA enabled');
        
        return $result;
    }
    
    /**
     * Disable 2FA for user
     */
    public static function disable($userId) {
        $db = Database::getInstance();
        
        $result = $db->execute(
            "UPDATE users 
             SET two_factor_enabled = FALSE, 
                 two_factor_secret = NULL, 
                 two_factor_backup_codes = NULL 
             WHERE user_id = ?",
            [$userId]
        );
        
        Auth::logAction('update', 'users', $userId, '2FA disabled');
        
        return $result;
    }
    
    /**
     * Get user's 2FA secret
     */
    public static function getSecret($userId) {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT two_factor_secret FROM users WHERE user_id = ?",
            [$userId]
        );
        
        return $user ? $user['two_factor_secret'] : null;
    }
    
    /**
     * Get user's backup codes
     */
    public static function getBackupCodes($userId) {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT two_factor_backup_codes FROM users WHERE user_id = ?",
            [$userId]
        );
        
        return $user ? $user['two_factor_backup_codes'] : null;
    }
    
    /**
     * Update backup codes after use
     */
    public static function updateBackupCodes($userId, $hashedCodes) {
        $db = Database::getInstance();
        
        $db->execute(
            "UPDATE users SET two_factor_backup_codes = ? WHERE user_id = ?",
            [$hashedCodes, $userId]
        );
    }
    
    /**
     * Count remaining backup codes
     */
    public static function countBackupCodes($hashedCodes) {
        if (empty($hashedCodes)) {
            return 0;
        }
        
        $codes = json_decode($hashedCodes, true);
        return is_array($codes) ? count($codes) : 0;
    }
    
    /**
     * Check if user requires 2FA verification
     * (Used after primary authentication)
     */
    public static function requiresVerification($userId) {
        // Check if user has 2FA enabled
        if (!self::isEnabled($userId)) {
            return false;
        }
        
        // Check if already verified in this session
        if (isset($_SESSION['two_factor_verified']) && $_SESSION['two_factor_verified'] === $userId) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Mark 2FA as verified in session
     */
    public static function markVerified($userId) {
        $_SESSION['two_factor_verified'] = $userId;
        $_SESSION['two_factor_verified_at'] = time();
    }
    
    /**
     * Clear 2FA verification status
     */
    public static function clearVerification() {
        unset($_SESSION['two_factor_verified']);
        unset($_SESSION['two_factor_verified_at']);
    }
}
