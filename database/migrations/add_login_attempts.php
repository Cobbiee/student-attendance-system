<?php
/**
 * Database Migration Script
 * Adds login_attempts table for security
 */

require_once __DIR__ . '/../../app/Helpers/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "Starting login_attempts migration...\n\n";
    
    // Login Attempts table
    echo "Creating login_attempts table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id SERIAL PRIMARY KEY,
            ip_address VARCHAR(45) UNIQUE NOT NULL,
            attempt_count INT DEFAULT 0,
            last_attempt_at TIMESTAMP NULL,
            locked_until TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create indexes
    echo "Creating indexes...\n";
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ip ON login_attempts (ip_address)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_locked ON login_attempts (locked_until)");
    
    echo "\n✓ Migration completed successfully!\n";
    
} catch (PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
