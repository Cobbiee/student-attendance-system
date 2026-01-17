<?php
/**
 * Database Seeder
 * Seeds initial data into the database
 */

require_once __DIR__ . '/../app/Helpers/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "Starting database seeding...\n\n";
    
    // Seed default administrator account
    echo "Creating default administrator account...\n";
    $adminEmail = 'admin@sams.edu';
    $adminPassword = password_hash('Admin@2024', PASSWORD_BCRYPT);
    
    $existing = $db->fetchOne("SELECT user_id FROM users WHERE email = ?", [$adminEmail]);
    if (!$existing) {
        $db->execute(
            "INSERT INTO users (email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, ?)",
            [$adminEmail, $adminPassword, 'System Administrator', 'administrator', 'active']
        );
        echo "✓ Administrator account created (Email: {$adminEmail}, Password: Admin@2024)\n";
    } else {
        echo "⚠ Administrator account already exists\n";
    }
    
    // Seed default attendance rule
    echo "\nCreating default attendance rule...\n";
    $existing = $db->fetchOne("SELECT rule_id FROM attendance_rules WHERE rule_name = ?", ['Default Rule']);
    if (!$existing) {
        $db->execute(
            "INSERT INTO attendance_rules (rule_name, minimum_attendance_percentage, absence_red_threshold_days, edit_lock_period_hours, is_active) 
             VALUES (?, ?, ?, ?, ?)",
            ['Default Rule', 75.00, 5, 24, 1]
        );
        echo "✓ Default attendance rule created (75% minimum, 5 days red threshold, 24 hours edit lock)\n";
    } else {
        echo "⚠ Default attendance rule already exists\n";
    }
    
    // Seed sample academic data
    echo "\nCreating sample academic structure...\n";
    
    // Sample Programmes
    $programmes = [
        ['NURS', 'Nursing', 'General Nursing Programme', 3],
        ['MIDW', 'Midwifery', 'Midwifery Programme', 3],
    ];
    
    foreach ($programmes as $prog) {
        $existing = $db->fetchOne("SELECT programme_id FROM programmes WHERE programme_code = ?", [$prog[0]]);
        if (!$existing) {
            $db->execute(
                "INSERT INTO programmes (programme_code, programme_name, description, duration_years, status) VALUES (?, ?, ?, ?, ?)",
                [$prog[0], $prog[1], $prog[2], $prog[3], 'active']
            );
            echo "✓ Programme created: {$prog[1]}\n";
        }
    }
    
    // Sample Levels
    $levels = [
        ['100', 'Level 100', 1],
        ['200', 'Level 200', 2],
        ['300', 'Level 300', 3],
    ];
    
    foreach ($levels as $level) {
        $existing = $db->fetchOne("SELECT level_id FROM levels WHERE level_code = ?", [$level[0]]);
        if (!$existing) {
            $db->execute(
                "INSERT INTO levels (level_code, level_name, level_order) VALUES (?, ?, ?)",
                $level
            );
            echo "✓ Level created: {$level[1]}\n";
        }
    }
    
    // Sample Academic Year
    $yearCode = '2024/2025';
    $existing = $db->fetchOne("SELECT academic_year_id FROM academic_years WHERE year_code = ?", [$yearCode]);
    if (!$existing) {
        $db->execute(
            "INSERT INTO academic_years (year_code, year_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?)",
            [$yearCode, 'Academic Year 2024/2025', '2024-09-01', '2025-06-30', 1, 'active']
        );
        $yearId = $db->lastInsertId();
        echo "✓ Academic year created: {$yearCode}\n";
        
        // Sample Semesters
        $db->execute(
            "INSERT INTO semesters (academic_year_id, semester_code, semester_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$yearId, 'SEM1-2024', 'First Semester 2024/2025', '2024-09-01', '2024-12-20', 1, 'active']
        );
        echo "✓ Semester created: First Semester 2024/2025\n";
        
        $db->execute(
            "INSERT INTO semesters (academic_year_id, semester_code, semester_name, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$yearId, 'SEM2-2025', 'Second Semester 2024/2025', '2025-01-06', '2025-06-30', 0, 'active']
        );
        echo "✓ Semester created: Second Semester 2024/2025\n";
    }
    
    // Create sample tutor account
    echo "\nCreating sample tutor account...\n";
    $tutorEmail = 'tutor@sams.edu';
    $tutorPassword = password_hash('Tutor@2024', PASSWORD_BCRYPT);
    
    $existing = $db->fetchOne("SELECT user_id FROM users WHERE email = ?", [$tutorEmail]);
    if (!$existing) {
        $db->execute(
            "INSERT INTO users (email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, ?)",
            [$tutorEmail, $tutorPassword, 'Sample Tutor', 'tutor', 'active']
        );
        echo "✓ Tutor account created (Email: {$tutorEmail}, Password: Tutor@2024)\n";
    } else {
        echo "⚠ Tutor account already exists\n";
    }
    
    echo "\n✓ Database seeding completed successfully!\n\n";
    echo "=== Default Login Credentials ===\n";
    echo "Administrator:\n";
    echo "  Email: admin@sams.edu\n";
    echo "  Password: Admin@2024\n\n";
    echo "Tutor:\n";
    echo "  Email: tutor@sams.edu\n";
    echo "  Password: Tutor@2024\n\n";
    echo "IMPORTANT: Change these passwords after first login!\n";
    
} catch (PDOException $e) {
    echo "\n✗ Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
