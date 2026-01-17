<?php
/**
 * Migration: Create Attendance Sessions Table
 * 
 * Creates attendance_sessions table and backfills data from attendance_records.
 * Links attendance_records to the new sessions.
 */

require_once __DIR__ . '/../../app/bootstrap.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "===========================================\n";
    echo "Migration: Create Attendance Sessions\n";
    echo "===========================================\n\n";

    // 1. Create attendance_sessions table
    echo "Creating 'attendance_sessions' table...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS attendance_sessions (
            session_id SERIAL PRIMARY KEY,
            course_id INTEGER NOT NULL REFERENCES courses(course_id) ON DELETE CASCADE,
            class_group_id INTEGER NOT NULL REFERENCES class_groups(class_group_id) ON DELETE CASCADE,
            tutor_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
            attendance_date DATE NOT NULL,
            start_time TIME NULL,
            end_time TIME NULL,
            status VARCHAR(20) DEFAULT 'open', -- scheduled, open, closed, locked
            type VARCHAR(20) DEFAULT 'lecture', -- lecture, lab, exam
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(course_id, class_group_id, tutor_id, attendance_date)
        )
    ");

    // 2. Add session_id to attendance_records
    echo "Adding 'session_id' column to attendance_records...\n";
    
    // Check if column exists
    $checkCol = $conn->query("
        SELECT column_name 
        FROM information_schema.columns 
        WHERE table_name = 'attendance_records' 
        AND column_name = 'session_id'
    ");
    
    if (!$checkCol->fetch()) {
        $conn->exec("ALTER TABLE attendance_records ADD COLUMN session_id INTEGER");
        echo "Column added.\n";
    } else {
        echo "Column already exists.\n";
    }

    // 3. Backfill Sessions
    echo "Backfilling sessions from existing records...\n";
    
    // Find unique combinations
    $sql = "
        SELECT DISTINCT 
            course_id, 
            class_group_id, 
            tutor_id, 
            attendance_date 
        FROM attendance_records
        WHERE session_id IS NULL
    ";
    
    $stmt = $conn->query($sql);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($groups) . " unique sessions to create.\n";
    
    $insertSession = $conn->prepare("
        INSERT INTO attendance_sessions 
        (course_id, class_group_id, tutor_id, attendance_date, status)
        VALUES (?, ?, ?, ?, ?)
        RETURNING session_id
    ");
    
    // MySQL fallback for RETURNING
    $isPgsql = $db->getDriver() === 'pgsql';
    if (!$isPgsql) {
        $insertSession = $conn->prepare("
            INSERT INTO attendance_sessions 
            (course_id, class_group_id, tutor_id, attendance_date, status)
            VALUES (?, ?, ?, ?, ?)
        ");
    }

    $updateRecords = $conn->prepare("
        UPDATE attendance_records 
        SET session_id = ? 
        WHERE course_id = ? 
        AND class_group_id = ? 
        AND tutor_id = ? 
        AND attendance_date = ?
    ");
    
    $conn->beginTransaction();
    
    foreach ($groups as $group) {
        // Determine status based on date
        $date = $group['attendance_date'];
        $status = (strtotime($date) < strtotime('today')) ? 'closed' : 'open';
        
        // Insert Session
        if ($isPgsql) {
            $insertSession->execute([
                $group['course_id'],
                $group['class_group_id'],
                $group['tutor_id'],
                $group['attendance_date'],
                $status
            ]);
            $sessionId = $insertSession->fetchColumn();
        } else {
            $insertSession->execute([
                $group['course_id'],
                $group['class_group_id'],
                $group['tutor_id'],
                $group['attendance_date'],
                $status
            ]);
            $sessionId = $conn->lastInsertId();
        }
        
        // Link Records
        $updateRecords->execute([
            $sessionId,
            $group['course_id'],
            $group['class_group_id'],
            $group['tutor_id'],
            $group['attendance_date']
        ]);
    }
    
    $conn->commit();
    echo "✓ Backfill complete.\n";

    // 4. Add Foreign Key Constraint (after backfill to avoid violations)
    echo "Adding Foreign Key constraint...\n";
    // Check constraint existence (simplified check, usually safe to try-catch or check name)
    try {
        $conn->exec("
            ALTER TABLE attendance_records 
            ADD CONSTRAINT fk_attendance_session 
            FOREIGN KEY (session_id) 
            REFERENCES attendance_sessions(session_id) 
            ON DELETE CASCADE
        ");
        echo "✓ FK Constraint added.\n";
    } catch (Exception $e) {
        echo "Note: FK might already exist or failed: " . $e->getMessage() . "\n";
    }

    echo "\nMigration completed successfully!\n";
    
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
