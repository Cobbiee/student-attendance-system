<?php
/**
 * Migration: Add is_draft column to attendance_records table
 * 
 * This migration adds the missing is_draft column to the attendance_records table.
 * This column is used to track draft attendance records that haven't been finalized.
 * 
 * Supports both PostgreSQL and MySQL databases.
 * 
 * Usage: Run this script from the command line
 * php add_is_draft_column.php
 */

require_once __DIR__ . '/../../app/bootstrap.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    $driver = $db->getDriver();
    
    echo "===========================================\n";
    echo "Migration: Add is_draft column\n";
    echo "Database Driver: " . strtoupper($driver) . "\n";
    echo "===========================================\n\n";
    
    // Check if column already exists (compatible with both PostgreSQL and MySQL)
    if ($driver === 'pgsql') {
        $checkColumn = $conn->query("
            SELECT column_name 
            FROM information_schema.columns 
            WHERE table_name = 'attendance_records' 
            AND column_name = 'is_draft'
            AND table_schema = 'public'
        ");
    } else {
        $checkColumn = $conn->query("
            SELECT column_name 
            FROM information_schema.columns 
            WHERE table_name = 'attendance_records' 
            AND column_name = 'is_draft'
            AND table_schema = DATABASE()
        ");
    }
    
    if ($checkColumn->fetch()) {
        echo "✓ Column 'is_draft' already exists in attendance_records table.\n";
        echo "No migration needed.\n";
        exit(0);
    }
    
    echo "Adding 'is_draft' column to attendance_records table...\n";
    
    // Add the is_draft column
    $conn->exec("
        ALTER TABLE attendance_records 
        ADD COLUMN is_draft BOOLEAN DEFAULT FALSE
    ");
    
    echo "✓ Successfully added 'is_draft' column.\n";
    
    // Set existing records to FALSE (not draft)
    echo "Setting existing records to is_draft = FALSE...\n";
    $conn->exec("UPDATE attendance_records SET is_draft = FALSE WHERE is_draft IS NULL");
    echo "✓ Existing records updated.\n";
    
    // Create index for better query performance
    echo "Creating index on 'is_draft' column...\n";
    
    // Check if index already exists
    if ($driver === 'pgsql') {
        $checkIndex = $conn->query("
            SELECT indexname FROM pg_indexes 
            WHERE tablename = 'attendance_records' 
            AND indexname = 'idx_attendance_draft'
        ");
    } else {
        $checkIndex = $conn->query("
            SHOW INDEX FROM attendance_records 
            WHERE Key_name = 'idx_attendance_draft'
        ");
    }
    
    if (!$checkIndex->fetch()) {
        $conn->exec("
            CREATE INDEX idx_attendance_draft ON attendance_records(is_draft)
        ");
        echo "✓ Successfully created index.\n";
    } else {
        echo "✓ Index already exists.\n";
    }
    
    echo "\n===========================================\n";
    echo "Migration completed successfully!\n";
    echo "===========================================\n";
    echo "\nDraft attendance feature is now ready to use.\n";
    
} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
