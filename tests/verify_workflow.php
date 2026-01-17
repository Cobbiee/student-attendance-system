<?php
/**
 * Workflow Verification Script
 */

require_once __DIR__ . '/../app/bootstrap.php';

echo "Starting workflow verification...\n";

try {
    $db = Database::getInstance();
    $taskModel = new Task();
    $userModel = new User();
    
    // 1. Get an admin and a tutor
    echo "1. Fetching users...\n";
    $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'administrator' LIMIT 1");
    $tutor = $db->fetchOne("SELECT * FROM users WHERE role = 'tutor' LIMIT 1");
    
    if (!$admin || !$tutor) {
        die("Error: Need at least one admin and one tutor to run tests.\n");
    }
    
    echo "   Admin: {$admin['full_name']} (ID: {$admin['user_id']})\n";
    echo "   Tutor: {$tutor['full_name']} (ID: {$tutor['user_id']})\n";
    
    // 2. Create a Task
    echo "2. Creating a test task...\n";
    $taskData = [
        'title' => 'Test Task ' . time(),
        'description' => 'This is a test task created by the verification script.',
        'assigned_to' => $tutor['user_id'],
        'created_by' => $admin['user_id'],
        'due_date' => date('Y-m-d', strtotime('+1 week')),
        'priority' => 'medium',
        'status' => 'assigned'
    ];
    
    $taskId = $taskModel->create($taskData);
    
    if (!$taskId) {
        throw new Exception("Failed to create task.");
    }
    echo "   Task created successfully with ID: $taskId\n";
    
    // 3. Verify Task Exists
    echo "3. Verifying task retrieval...\n";
    $task = $taskModel->find($taskId);
    if (!$task || $task['title'] !== $taskData['title']) {
        throw new Exception("Task retrieval failed or data mismatch.");
    }
    echo "   Task verified: {$task['title']}\n";
    
    // 4. Test Assignment Logic
    echo "4. Testing assignment listing...\n";
    $assignedTasks = $taskModel->getAssignedTasks($tutor['user_id']);
    $found = false;
    foreach ($assignedTasks as $t) {
        if ($t['task_id'] == $taskId) {
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        throw new Exception("Task not found in tutor's assignment list.");
    }
    echo "   Task found in tutor's list.\n";
    
    // 5. Cleanup
    echo "5. Cleaning up test data...\n";
    $db->query("DELETE FROM tasks WHERE task_id = ?", [$taskId]);
    echo "   Test task deleted.\n";
    
    echo "Verification passed successfully!\n";
    
} catch (Exception $e) {
    echo "Verification Failed: " . $e->getMessage() . "\n";
    exit(1);
}
