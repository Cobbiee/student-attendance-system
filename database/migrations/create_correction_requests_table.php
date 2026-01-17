<?php
/**
 * Migration: Create Correction Requests Table
 * 
 * Creates table for handling attendance correction workflows.
 * Links to attendance_records (the record to be corrected).
 */

require_once __DIR__ . '/../../app/bootstrap.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "===========================================\n";
    echo "Migration: Create Correction Requests Table\n";
    echo "===========================================\n\n";

    // 1. Create correction_requests table
    echo "Creating 'correction_requests' table...\n";
    
    // Check if table exists
    $checkTable = $conn->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_name = 'correction_requests'
    ");
    
    if (!$checkTable->fetch()) {
        $conn->exec("
            CREATE TABLE correction_requests (
                request_id SERIAL PRIMARY KEY,
                attendance_id INTEGER NOT NULL REFERENCES attendance_records(attendance_id) ON DELETE CASCADE,
                requester_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
                
                -- Proposed changes
                current_status VARCHAR(20) NOT NULL,
                proposed_status VARCHAR(20) NOT NULL,
                reason TEXT NOT NULL,
                
                -- Workflow status
                status VARCHAR(20) DEFAULT 'pending', -- pending, approved, rejected
                admin_remarks TEXT,
                reviewer_id INTEGER REFERENCES users(user_id) ON DELETE SET NULL,
                reviewed_at TIMESTAMP,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "✓ Table 'correction_requests' created.\n";
        
        // Add indexes
        $conn->exec("CREATE INDEX idx_correction_requests_status ON correction_requests(status)");
        $conn->exec("CREATE INDEX idx_correction_requests_requester ON correction_requests(requester_id)");
        $conn->exec("CREATE INDEX idx_correction_requests_attendance ON correction_requests(attendance_id)");
        echo "✓ Indexes created.\n";
        
    } else {
        echo "✓ Table 'correction_requests' already exists.\n";
    }

    echo "\nMigration completed successfully!\n";
    
} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
