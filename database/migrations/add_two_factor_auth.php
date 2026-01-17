<?php
/**
 * Add Two-Factor Authentication Support
 * Adds 2FA secret and backup codes columns to users table
 */

require_once __DIR__ . '/../../app/Helpers/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "Adding two-factor authentication support...\n\n";
    
    if ($db->isPgsql()) {
        // PostgreSQL
        echo "Detected PostgreSQL database\n";
        
        // Check if columns already exist
        $checkColumn = $pdo->query("SELECT column_name FROM information_schema.columns 
                                     WHERE table_name = 'users' AND column_name = 'two_factor_secret'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_secret column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_secret VARCHAR(255) NULL");
        } else {
            echo "Column two_factor_secret already exists\n";
        }
        
        $checkColumn = $pdo->query("SELECT column_name FROM information_schema.columns 
                                     WHERE table_name = 'users' AND column_name = 'two_factor_backup_codes'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_backup_codes column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_backup_codes TEXT NULL");
        } else {
            echo "Column two_factor_backup_codes already exists\n";
        }
        
        $checkColumn = $pdo->query("SELECT column_name FROM information_schema.columns 
                                     WHERE table_name = 'users' AND column_name = 'two_factor_enabled'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_enabled column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_enabled BOOLEAN DEFAULT FALSE");
        } else {
            echo "Column two_factor_enabled already exists\n";
        }
        
    } else {
        // MySQL
        echo "Detected MySQL database\n";
        
        // Check if columns already exist
        $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'two_factor_secret'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_secret column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_secret VARCHAR(255) NULL");
        } else {
            echo "Column two_factor_secret already exists\n";
        }
        
        $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'two_factor_backup_codes'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_backup_codes column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_backup_codes TEXT NULL");
        } else {
            echo "Column two_factor_backup_codes already exists\n";
        }
        
        $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'two_factor_enabled'");
        
        if ($checkColumn->rowCount() === 0) {
            echo "Adding two_factor_enabled column...\n";
            $pdo->exec("ALTER TABLE users ADD COLUMN two_factor_enabled BOOLEAN DEFAULT FALSE");
        } else {
            echo "Column two_factor_enabled already exists\n";
        }
    }
    
    echo "\n✓ Two-factor authentication support added successfully!\n";
    echo "New columns:\n";
    echo "  - two_factor_secret (VARCHAR 255, NULL)\n";
    echo "  - two_factor_backup_codes (TEXT, NULL)\n";
    echo "  - two_factor_enabled (BOOLEAN, DEFAULT FALSE)\n";
    
} catch (PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
