<?php
/**
 * Database Migration Script
 * Creates all database tables for SAMS
 */

require_once __DIR__ . '/../app/Helpers/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "Starting database migration...\n\n";
    
    // Users table
    echo "Creating users table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            role ENUM('administrator', 'tutor') NOT NULL,
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL,
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Programmes table
    echo "Creating programmes table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS programmes (
            programme_id INT AUTO_INCREMENT PRIMARY KEY,
            programme_code VARCHAR(50) UNIQUE NOT NULL,
            programme_name VARCHAR(255) NOT NULL,
            description TEXT,
            duration_years INT NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_code (programme_code),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Levels table
    echo "Creating levels table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS levels (
            level_id INT AUTO_INCREMENT PRIMARY KEY,
            level_code VARCHAR(50) UNIQUE NOT NULL,
            level_name VARCHAR(100) NOT NULL,
            level_order INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_code (level_code),
            INDEX idx_order (level_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Academic Years table
    echo "Creating academic_years table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS academic_years (
            academic_year_id INT AUTO_INCREMENT PRIMARY KEY,
            year_code VARCHAR(50) UNIQUE NOT NULL,
            year_name VARCHAR(100) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            is_current BOOLEAN DEFAULT FALSE,
            status ENUM('active', 'archived') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_code (year_code),
            INDEX idx_current (is_current),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Semesters table
    echo "Creating semesters table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS semesters (
            semester_id INT AUTO_INCREMENT PRIMARY KEY,
            academic_year_id INT NOT NULL,
            semester_code VARCHAR(50) NOT NULL,
            semester_name VARCHAR(100) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            is_current BOOLEAN DEFAULT FALSE,
            status ENUM('active', 'completed', 'archived') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (academic_year_id) REFERENCES academic_years(academic_year_id) ON DELETE CASCADE,
            INDEX idx_year (academic_year_id),
            INDEX idx_code (semester_code),
            INDEX idx_current (is_current),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Class Groups table
    echo "Creating class_groups table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_groups (
            class_group_id INT AUTO_INCREMENT PRIMARY KEY,
            group_code VARCHAR(50) UNIQUE NOT NULL,
            group_name VARCHAR(255) NOT NULL,
            programme_id INT NOT NULL,
            level_id INT NOT NULL,
            academic_year_id INT NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (programme_id) REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            FOREIGN KEY (level_id) REFERENCES levels(level_id) ON DELETE RESTRICT,
            FOREIGN KEY (academic_year_id) REFERENCES academic_years(academic_year_id) ON DELETE RESTRICT,
            INDEX idx_code (group_code),
            INDEX idx_programme (programme_id),
            INDEX idx_level (level_id),
            INDEX idx_year (academic_year_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Students table
    echo "Creating students table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS students (
            student_id INT AUTO_INCREMENT PRIMARY KEY,
            student_number VARCHAR(50) UNIQUE NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE,
            phone_number VARCHAR(20),
            programme_id INT NOT NULL,
            level_id INT NOT NULL,
            class_group_id INT NOT NULL,
            enrollment_status ENUM('active', 'deferred', 'graduated', 'withdrawn') DEFAULT 'active',
            enrollment_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (programme_id) REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            FOREIGN KEY (level_id) REFERENCES levels(level_id) ON DELETE RESTRICT,
            FOREIGN KEY (class_group_id) REFERENCES class_groups(class_group_id) ON DELETE RESTRICT,
            INDEX idx_student_number (student_number),
            INDEX idx_programme (programme_id),
            INDEX idx_level (level_id),
            INDEX idx_class_group (class_group_id),
            INDEX idx_status (enrollment_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Courses table
    echo "Creating courses table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS courses (
            course_id INT AUTO_INCREMENT PRIMARY KEY,
            course_code VARCHAR(50) UNIQUE NOT NULL,
            course_name VARCHAR(255) NOT NULL,
            course_description TEXT,
            credit_hours INT,
            programme_id INT NOT NULL,
            level_id INT NOT NULL,
            semester_id INT NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (programme_id) REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            FOREIGN KEY (level_id) REFERENCES levels(level_id) ON DELETE RESTRICT,
            FOREIGN KEY (semester_id) REFERENCES semesters(semester_id) ON DELETE RESTRICT,
            INDEX idx_code (course_code),
            INDEX idx_programme (programme_id),
            INDEX idx_level (level_id),
            INDEX idx_semester (semester_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Course Assignments table
    echo "Creating course_assignments table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS course_assignments (
            assignment_id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            tutor_id INT NOT NULL,
            class_group_id INT NOT NULL,
            status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
            FOREIGN KEY (tutor_id) REFERENCES users(user_id) ON DELETE RESTRICT,
            FOREIGN KEY (class_group_id) REFERENCES class_groups(class_group_id) ON DELETE CASCADE,
            UNIQUE KEY unique_assignment (course_id, tutor_id, class_group_id),
            INDEX idx_course (course_id),
            INDEX idx_tutor (tutor_id),
            INDEX idx_class_group (class_group_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Attendance Records table
    echo "Creating attendance_records table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS attendance_records (
            attendance_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            tutor_id INT NOT NULL,
            class_group_id INT NOT NULL,
            attendance_date DATE NOT NULL,
            attendance_status ENUM('present', 'absent', 'late') NOT NULL,
            is_draft BOOLEAN DEFAULT FALSE,
            marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            edited_at TIMESTAMP NULL,
            edited_by INT NULL,
            is_locked BOOLEAN DEFAULT FALSE,
            remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
            FOREIGN KEY (tutor_id) REFERENCES users(user_id) ON DELETE RESTRICT,
            FOREIGN KEY (class_group_id) REFERENCES class_groups(class_group_id) ON DELETE CASCADE,
            FOREIGN KEY (edited_by) REFERENCES users(user_id) ON DELETE SET NULL,
            UNIQUE KEY unique_attendance (student_id, course_id, attendance_date),
            INDEX idx_student (student_id),
            INDEX idx_course (course_id),
            INDEX idx_tutor (tutor_id),
            INDEX idx_date (attendance_date),
            INDEX idx_status (attendance_status),
            INDEX idx_locked (is_locked)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Attendance Rules table
    echo "Creating attendance_rules table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS attendance_rules (
            rule_id INT AUTO_INCREMENT PRIMARY KEY,
            rule_name VARCHAR(255) UNIQUE NOT NULL,
            minimum_attendance_percentage DECIMAL(5,2) NOT NULL,
            absence_red_threshold_days INT NOT NULL,
            edit_lock_period_hours INT NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // System Logs table
    echo "Creating system_logs table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_logs (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action_type ENUM('login', 'logout', 'create', 'update', 'delete', 'export', 'upload') NOT NULL,
            entity_type VARCHAR(100) NOT NULL,
            entity_id INT NULL,
            action_description TEXT NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
            INDEX idx_user (user_id),
            INDEX idx_action (action_type),
            INDEX idx_entity (entity_type),
            INDEX idx_date (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    echo "\n✓ Database migration completed successfully!\n";
    echo "All tables have been created.\n";
    
} catch (PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
