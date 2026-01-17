<?php
/**
 * Migration: Create RBAC Tables
 * 
 * Creates permissions, roles, role_permissions, and user_roles tables.
 * Migrates existing ENUM-based roles to the new tables.
 */

require_once __DIR__ . '/../../app/bootstrap.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    $driver = $db->getDriver();
    
    echo "===========================================\n";
    echo "Migration: Create RBAC Tables\n";
    echo "===========================================\n\n";

    // 1. Create permissions table
    echo "Creating 'permissions' table...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS permissions (
            permission_id SERIAL PRIMARY KEY,
            code VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 2. Create roles table
    echo "Creating 'roles' table...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS roles (
            role_id SERIAL PRIMARY KEY,
            name VARCHAR(50) NOT NULL UNIQUE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // 3. Create role_permissions table
    echo "Creating 'role_permissions' table...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS role_permissions (
            role_id INTEGER NOT NULL REFERENCES roles(role_id) ON DELETE CASCADE,
            permission_id INTEGER NOT NULL REFERENCES permissions(permission_id) ON DELETE CASCADE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (role_id, permission_id)
        )
    ");

    // 4. Create user_roles table
    echo "Creating 'user_roles' table...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS user_roles (
            user_id INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
            role_id INTEGER NOT NULL REFERENCES roles(role_id) ON DELETE CASCADE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, role_id)
        )
    ");

    // 5. Seed Default Roles
    echo "Seeding default roles...\n";
    $roles = [
        ['administrator', 'System Administrator with full access'],
        ['tutor', 'Academic staff with access to assigned courses']
    ];
    
    $stmtRole = $conn->prepare("INSERT INTO roles (name, description) VALUES (?, ?) ON CONFLICT (name) DO NOTHING");
    // MySQL alternative if needed, but assuming PGSQL syntax for ON CONFLICT based on previous file context.
    // Actually the previous file had if ($driver === 'pgsql'). Let's stick to standard SQL or handle both.
    // However, ON CONFLICT is PG specific. MySQL uses ON DUPLICATE KEY UPDATE.
    // For simplicity in this env, I'll use a check-then-insert approach or try-catch.
    
    foreach ($roles as $role) {
        $check = $conn->prepare("SELECT role_id FROM roles WHERE name = ?");
        $check->execute([$role[0]]);
        if (!$check->fetch()) {
            $stmtRole->execute($role);
        }
    }

    // 6. Migrate Existing Users
    echo "Migrating existing users to user_roles...\n";
    // Get all users with their legacy role
    $stmtUsers = $conn->query("SELECT user_id, role FROM users");
    $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

    $stmtAssign = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
    
    // Get Role IDs
    $stmtGetRoleId = $conn->prepare("SELECT role_id FROM roles WHERE name = ?");
    
    foreach ($users as $user) {
        // Map 'administrator' (enum) to 'administrator' (role table)
        // Map 'tutor' (enum) to 'tutor' (role table)
        $roleName = $user['role']; 
        
        $stmtGetRoleId->execute([$roleName]);
        $roleRow = $stmtGetRoleId->fetch(PDO::FETCH_ASSOC);
        
        if ($roleRow) {
            // Check if already assigned
            $checkAssign = $conn->prepare("SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = ?");
            $checkAssign->execute([$user['user_id'], $roleRow['role_id']]);
            if (!$checkAssign->fetch()) {
                $stmtAssign->execute([$user['user_id'], $roleRow['role_id']]);
            }
        }
    }

    echo "✓ RBAC Tables created and populated.\n";
    
} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
