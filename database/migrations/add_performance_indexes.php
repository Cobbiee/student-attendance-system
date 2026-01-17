<?php
/**
 * Migration: Add performance indexes
 * 
 * Adds composite indexes to improve query performance for common operations
 * 
 * Usage: php add_performance_indexes.php
 */

require_once __DIR__ . '/../../app/bootstrap.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    $driver = $db->getDriver();
    
    echo "===========================================\n";
    echo "Migration: Add Performance Indexes\n";
    echo "Database Driver: " . strtoupper($driver) . "\n";
    echo "===========================================\n\n";
    
    $indexes = [
        // Attendance records - common query patterns
        [
            'table' => 'attendance_records',
            'name' => 'idx_attendance_tutor_date',
            'columns' => 'tutor_id, attendance_date'
        ],
        [
            'table' => 'attendance_records',
            'name' => 'idx_attendance_course_class_date',
            'columns' => 'course_id, class_group_id, attendance_date'
        ],
        [
            'table' => 'attendance_records',
            'name' => 'idx_attendance_draft_marked',
            'columns' => 'is_draft, marked_at'
        ],
        [
            'table' => 'attendance_records',
            'name' => 'idx_attendance_student_status',
            'columns' => 'student_id, attendance_status'
        ],
        
        // Course assignments - tutor lookups
        [
            'table' => 'course_assignments',
            'name' => 'idx_assignments_tutor_status',
            'columns' => 'tutor_id, status'
        ],
        
        // Students - class group lookups
        [
            'table' => 'students',
            'name' => 'idx_students_class_status',
            'columns' => 'class_group_id, enrollment_status'
        ],
        // Students - name search
        [
            'table' => 'students',
            'name' => 'idx_students_name',
            'columns' => 'last_name, first_name'
        ],
        
        // System logs - filtering
        [
            'table' => 'system_logs',
            'name' => 'idx_logs_action_created',
            'columns' => 'action_type, created_at'
        ],
        [
            'table' => 'system_logs',
            'name' => 'idx_logs_entity_created',
            'columns' => 'entity_type, created_at'
        ],
        [
            'table' => 'system_logs',
            'name' => 'idx_logs_entity_lookup',
            'columns' => 'entity_type, entity_id'
        ],
    ];
    
    $created = 0;
    $skipped = 0;
    
    foreach ($indexes as $index) {
        echo "Checking index: {$index['name']}...\n";
        
        // Check if index exists
        $exists = false;
        if ($driver === 'pgsql') {
            $check = $conn->query("
                SELECT indexname FROM pg_indexes 
                WHERE tablename = '{$index['table']}' 
                AND indexname = '{$index['name']}'
            ");
            $exists = (bool)$check->fetch();
        } else {
            $check = $conn->query("
                SHOW INDEX FROM {$index['table']} 
                WHERE Key_name = '{$index['name']}'
            ");
            $exists = (bool)$check->fetch();
        }
        
        if ($exists) {
            echo "  - Skipped: Index already exists\n";
            $skipped++;
            continue;
        }
        
        // Create index
        try {
            $conn->exec("CREATE INDEX {$index['name']} ON {$index['table']} ({$index['columns']})");
            echo "  - Created: {$index['name']} ON {$index['table']} ({$index['columns']})\n";
            $created++;
        } catch (PDOException $e) {
            echo "  - Error: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n===========================================\n";
    echo "Migration completed!\n";
    echo "Indexes created: {$created}\n";
    echo "Indexes skipped: {$skipped}\n";
    echo "===========================================\n";
    
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
