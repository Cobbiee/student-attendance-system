<?php
/**
 * PostgreSQL Database Migration Script
 * Creates all database tables for SAMS on Neon PostgreSQL
 */

require_once __DIR__ . '/../../app/Helpers/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "Starting PostgreSQL database migration for SAMS...\n\n";
    
    // Drop existing tables (in reverse order of dependencies)
    echo "Dropping existing tables if they exist...\n";
    $pdo->exec("DROP TABLE IF EXISTS system_logs CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS attendance_rules CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS attendance_records CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS course_assignments CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS courses CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS students CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS class_groups CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS semesters CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS academic_years CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS levels CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS programmes CASCADE");
    $pdo->exec("DROP TABLE IF EXISTS users CASCADE");
    
    // Drop custom types if they exist
    $pdo->exec("DROP TYPE IF EXISTS user_role CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS user_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS programme_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS academic_year_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS semester_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS class_group_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS enrollment_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS course_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS assignment_status CASCADE");
    $pdo->exec("DROP TYPE IF EXISTS attendance_status CASCADE");
    
    // Create custom types (PostgreSQL equivalent of ENUM)
    echo "Creating custom types...\n";
    $pdo->exec("CREATE TYPE user_role AS ENUM ('administrator', 'tutor')");
    $pdo->exec("CREATE TYPE user_status AS ENUM ('active', 'inactive', 'suspended')");
    $pdo->exec("CREATE TYPE programme_status AS ENUM ('active', 'inactive')");
    $pdo->exec("CREATE TYPE academic_year_status AS ENUM ('active', 'archived')");
    $pdo->exec("CREATE TYPE semester_status AS ENUM ('active', 'completed', 'archived')");
    $pdo->exec("CREATE TYPE class_group_status AS ENUM ('active', 'inactive')");
    $pdo->exec("CREATE TYPE enrollment_status AS ENUM ('active', 'deferred', 'graduated', 'withdrawn')");
    $pdo->exec("CREATE TYPE course_status AS ENUM ('active', 'inactive')");
    $pdo->exec("CREATE TYPE assignment_status AS ENUM ('active', 'completed', 'cancelled')");
    $pdo->exec("CREATE TYPE attendance_status AS ENUM ('present', 'absent', 'late')");
    
    // Users table
    echo "Creating users table...\n";
    $pdo->exec("
        CREATE TABLE users (
            user_id SERIAL PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            role user_role NOT NULL,
            status user_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL
        )
    ");
    $pdo->exec("CREATE INDEX idx_users_email ON users(email)");
    $pdo->exec("CREATE INDEX idx_users_role ON users(role)");
    $pdo->exec("CREATE INDEX idx_users_status ON users(status)");
    
    // Programmes table
    echo "Creating programmes table...\n";
    $pdo->exec("
        CREATE TABLE programmes (
            programme_id SERIAL PRIMARY KEY,
            programme_code VARCHAR(50) UNIQUE NOT NULL,
            programme_name VARCHAR(255) NOT NULL,
            description TEXT,
            duration_years INTEGER NOT NULL,
            status programme_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_programmes_code ON programmes(programme_code)");
    $pdo->exec("CREATE INDEX idx_programmes_status ON programmes(status)");
    
    // Levels table
    echo "Creating levels table...\n";
    $pdo->exec("
        CREATE TABLE levels (
            level_id SERIAL PRIMARY KEY,
            level_code VARCHAR(50) UNIQUE NOT NULL,
            level_name VARCHAR(100) NOT NULL,
            level_order INTEGER NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_levels_code ON levels(level_code)");
    $pdo->exec("CREATE INDEX idx_levels_order ON levels(level_order)");
    
    // Academic Years table
    echo "Creating academic_years table...\n";
    $pdo->exec("
        CREATE TABLE academic_years (
            academic_year_id SERIAL PRIMARY KEY,
            year_code VARCHAR(50) UNIQUE NOT NULL,
            year_name VARCHAR(100) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            is_current BOOLEAN DEFAULT FALSE,
            status academic_year_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_academic_years_code ON academic_years(year_code)");
    $pdo->exec("CREATE INDEX idx_academic_years_current ON academic_years(is_current)");
    $pdo->exec("CREATE INDEX idx_academic_years_status ON academic_years(status)");
    
    // Semesters table
    echo "Creating semesters table...\n";
    $pdo->exec("
        CREATE TABLE semesters (
            semester_id SERIAL PRIMARY KEY,
            academic_year_id INTEGER NOT NULL REFERENCES academic_years(academic_year_id) ON DELETE CASCADE,
            semester_code VARCHAR(50) NOT NULL,
            semester_name VARCHAR(100) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            is_current BOOLEAN DEFAULT FALSE,
            status semester_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_semesters_year ON semesters(academic_year_id)");
    $pdo->exec("CREATE INDEX idx_semesters_code ON semesters(semester_code)");
    $pdo->exec("CREATE INDEX idx_semesters_current ON semesters(is_current)");
    $pdo->exec("CREATE INDEX idx_semesters_status ON semesters(status)");
    
    // Class Groups table
    echo "Creating class_groups table...\n";
    $pdo->exec("
        CREATE TABLE class_groups (
            class_group_id SERIAL PRIMARY KEY,
            group_code VARCHAR(50) UNIQUE NOT NULL,
            class_group_name VARCHAR(255) NOT NULL,
            programme_id INTEGER NOT NULL REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            level_id INTEGER NOT NULL REFERENCES levels(level_id) ON DELETE RESTRICT,
            academic_year_id INTEGER NOT NULL REFERENCES academic_years(academic_year_id) ON DELETE RESTRICT,
            status class_group_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_class_groups_code ON class_groups(group_code)");
    $pdo->exec("CREATE INDEX idx_class_groups_programme ON class_groups(programme_id)");
    $pdo->exec("CREATE INDEX idx_class_groups_level ON class_groups(level_id)");
    $pdo->exec("CREATE INDEX idx_class_groups_year ON class_groups(academic_year_id)");
    $pdo->exec("CREATE INDEX idx_class_groups_status ON class_groups(status)");
    
    // Students table
    echo "Creating students table...\n";
    $pdo->exec("
        CREATE TABLE students (
            student_id SERIAL PRIMARY KEY,
            student_number VARCHAR(50) UNIQUE NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(255) UNIQUE,
            phone_number VARCHAR(20),
            programme_id INTEGER NOT NULL REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            level_id INTEGER NOT NULL REFERENCES levels(level_id) ON DELETE RESTRICT,
            class_group_id INTEGER NOT NULL REFERENCES class_groups(class_group_id) ON DELETE RESTRICT,
            enrollment_status enrollment_status DEFAULT 'active',
            enrollment_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_students_number ON students(student_number)");
    $pdo->exec("CREATE INDEX idx_students_programme ON students(programme_id)");
    $pdo->exec("CREATE INDEX idx_students_level ON students(level_id)");
    $pdo->exec("CREATE INDEX idx_students_class_group ON students(class_group_id)");
    $pdo->exec("CREATE INDEX idx_students_status ON students(enrollment_status)");
    
    // Courses table
    echo "Creating courses table...\n";
    $pdo->exec("
        CREATE TABLE courses (
            course_id SERIAL PRIMARY KEY,
            course_code VARCHAR(50) UNIQUE NOT NULL,
            course_name VARCHAR(255) NOT NULL,
            description TEXT,
            credits DECIMAL(4,1),
            programme_id INTEGER NOT NULL REFERENCES programmes(programme_id) ON DELETE RESTRICT,
            level_id INTEGER NOT NULL REFERENCES levels(level_id) ON DELETE RESTRICT,
            semester_id INTEGER NOT NULL REFERENCES semesters(semester_id) ON DELETE RESTRICT,
            status course_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_courses_code ON courses(course_code)");
    $pdo->exec("CREATE INDEX idx_courses_programme ON courses(programme_id)");
    $pdo->exec("CREATE INDEX idx_courses_level ON courses(level_id)");
    $pdo->exec("CREATE INDEX idx_courses_semester ON courses(semester_id)");
    $pdo->exec("CREATE INDEX idx_courses_status ON courses(status)");
    
    // Course Assignments table
    echo "Creating course_assignments table...\n";
    $pdo->exec("
        CREATE TABLE course_assignments (
            assignment_id SERIAL PRIMARY KEY,
            course_id INTEGER NOT NULL REFERENCES courses(course_id) ON DELETE CASCADE,
            tutor_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
            class_group_id INTEGER NOT NULL REFERENCES class_groups(class_group_id) ON DELETE CASCADE,
            status assignment_status DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(course_id, tutor_id, class_group_id)
        )
    ");
    $pdo->exec("CREATE INDEX idx_course_assignments_course ON course_assignments(course_id)");
    $pdo->exec("CREATE INDEX idx_course_assignments_tutor ON course_assignments(tutor_id)");
    $pdo->exec("CREATE INDEX idx_course_assignments_class_group ON course_assignments(class_group_id)");
    $pdo->exec("CREATE INDEX idx_course_assignments_status ON course_assignments(status)");
    
    // Attendance Records table
    echo "Creating attendance_records table...\n";
    $pdo->exec("
        CREATE TABLE attendance_records (
            attendance_id SERIAL PRIMARY KEY,
            student_id INTEGER NOT NULL REFERENCES students(student_id) ON DELETE CASCADE,
            course_id INTEGER NOT NULL REFERENCES courses(course_id) ON DELETE CASCADE,
            tutor_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE RESTRICT,
            class_group_id INTEGER NOT NULL REFERENCES class_groups(class_group_id) ON DELETE CASCADE,
            attendance_date DATE NOT NULL,
            attendance_status attendance_status NOT NULL,
            marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            edited_at TIMESTAMP NULL,
            edited_by INTEGER REFERENCES users(user_id) ON DELETE SET NULL,
            is_locked BOOLEAN DEFAULT FALSE,
            remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(student_id, course_id, attendance_date)
        )
    ");
    $pdo->exec("CREATE INDEX idx_attendance_student ON attendance_records(student_id)");
    $pdo->exec("CREATE INDEX idx_attendance_course ON attendance_records(course_id)");
    $pdo->exec("CREATE INDEX idx_attendance_tutor ON attendance_records(tutor_id)");
    $pdo->exec("CREATE INDEX idx_attendance_date ON attendance_records(attendance_date)");
    $pdo->exec("CREATE INDEX idx_attendance_status ON attendance_records(attendance_status)");
    $pdo->exec("CREATE INDEX idx_attendance_locked ON attendance_records(is_locked)");
    
    // Attendance Rules table
    echo "Creating attendance_rules table...\n";
    $pdo->exec("
        CREATE TABLE attendance_rules (
            rule_id SERIAL PRIMARY KEY,
            minimum_attendance_percentage DECIMAL(5,2) NOT NULL DEFAULT 75.00,
            absent_threshold_days INTEGER NOT NULL DEFAULT 5,
            late_threshold_count INTEGER NOT NULL DEFAULT 10,
            lock_period_hours INTEGER NOT NULL DEFAULT 24,
            notification_enabled BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // System Logs table
    echo "Creating system_logs table...\n";
    $pdo->exec("
        CREATE TABLE system_logs (
            log_id SERIAL PRIMARY KEY,
            user_id INTEGER REFERENCES users(user_id) ON DELETE SET NULL,
            action_type VARCHAR(50) NOT NULL,
            entity_type VARCHAR(100) NOT NULL,
            entity_id INTEGER,
            action_description TEXT NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $pdo->exec("CREATE INDEX idx_system_logs_user ON system_logs(user_id)");
    $pdo->exec("CREATE INDEX idx_system_logs_action ON system_logs(action_type)");
    $pdo->exec("CREATE INDEX idx_system_logs_entity ON system_logs(entity_type)");
    $pdo->exec("CREATE INDEX idx_system_logs_created ON system_logs(created_at)");
    
    echo "\n✓ All tables created successfully!\n\n";
    echo "Database migration completed. Ready to seed data.\n";
    echo "Run: php database/seeders/DatabaseSeeder.php\n";
    
} catch (PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
