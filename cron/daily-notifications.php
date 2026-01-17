<?php
/**
 * Daily Email Notifications Cron Job
 * 
 * This script should be run daily at the configured reminder time:
 * 0 9 * * * php /path/to/cron/daily-notifications.php >> /path/to/storage/logs/cron.log 2>&1
 * 
 * Functions:
 * 1. Send attendance reminders to tutors with pending classes
 * 2. Send low attendance alerts to administrators
 */

// Prevent direct browser access
if (php_sapi_name() !== 'cli' && !defined('CRON_ALLOWED')) {
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../app/bootstrap.php';

echo "===========================================\n";
echo "SAMS Daily Email Notifications\n";
echo "Started: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

try {
    $db = Database::getInstance();
    $emailConfig = require BASE_PATH . '/config/email.php';
    
    if (!$emailConfig['enabled']) {
        echo "Email system is disabled. Exiting.\n";
        exit(0);
    }
    
    $today = date('Y-m-d');
    
    // =========================================
    // Step 1: Attendance Reminders
    // =========================================
    if (!empty($emailConfig['notifications']['attendance_reminders'])) {
        echo "Step 1: Sending attendance reminders...\n";
        
        // Get tutors with pending attendance for today
        $tutorsWithPending = $db->fetchAll(
            "SELECT DISTINCT 
                u.user_id,
                u.full_name,
                u.email
             FROM users u
             JOIN course_assignments ca ON u.user_id = ca.tutor_id
             WHERE u.role = 'tutor' 
             AND u.status = 'active'
             AND ca.status = 'active'
             AND NOT EXISTS (
                SELECT 1 FROM attendance_records ar 
                WHERE ar.course_id = ca.course_id 
                AND ar.class_group_id = ca.class_group_id 
                AND ar.attendance_date = ?
                AND ar.is_draft = FALSE
             )",
            [$today]
        );
        
        $emailsSent = 0;
        foreach ($tutorsWithPending as $tutor) {
            if (empty($tutor['email'])) continue;
            
            // Get their pending courses
            $pendingCourses = $db->fetchAll(
                "SELECT 
                    c.course_code,
                    c.course_name,
                    cg.group_name as class_group_name
                 FROM course_assignments ca
                 JOIN courses c ON ca.course_id = c.course_id
                 JOIN class_groups cg ON ca.class_group_id = cg.class_group_id
                 WHERE ca.tutor_id = ?
                 AND ca.status = 'active'
                 AND NOT EXISTS (
                    SELECT 1 FROM attendance_records ar 
                    WHERE ar.course_id = ca.course_id 
                    AND ar.class_group_id = ca.class_group_id 
                    AND ar.attendance_date = ?
                    AND ar.is_draft = FALSE
                 )",
                [$tutor['user_id'], $today]
            );
            
            if (!empty($pendingCourses)) {
                $result = Email::sendAttendanceReminder(
                    $tutor['email'],
                    $tutor['full_name'],
                    $pendingCourses
                );
                
                if ($result) {
                    $emailsSent++;
                    echo "  - Reminder sent to: {$tutor['email']} ({$tutor['full_name']})\n";
                } else {
                    echo "  - Failed to send to: {$tutor['email']} - " . Email::getLastError() . "\n";
                }
            }
        }
        
        echo "  - Total reminder emails sent: {$emailsSent}\n";
    } else {
        echo "Step 1: Attendance reminders disabled\n";
    }
    
    // =========================================
    // Step 2: Low Attendance Alerts
    // =========================================
    if (!empty($emailConfig['notifications']['low_attendance_alerts'])) {
        echo "\nStep 2: Checking for low attendance alerts...\n";
        
        $threshold = $emailConfig['notifications']['low_attendance_threshold'] ?? 75;
        
        // Get students with low attendance
        $lowAttendance = $db->fetchAll(
            "SELECT 
                s.student_id,
                s.student_number,
                s.full_name,
                COUNT(*) as total_classes,
                SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
                ROUND(100.0 * SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) / COUNT(*), 1) as attendance_pct
             FROM students s
             JOIN attendance_records ar ON s.student_id = ar.student_id
             WHERE s.enrollment_status = 'active'
             AND ar.is_draft = FALSE
             GROUP BY s.student_id, s.student_number, s.full_name
             HAVING ROUND(100.0 * SUM(CASE WHEN ar.attendance_status = 'present' THEN 1 ELSE 0 END) / COUNT(*), 1) < ?
             ORDER BY attendance_pct ASC
             LIMIT 50",
            [$threshold]
        );
        
        if (!empty($lowAttendance)) {
            // Get admin emails
            $admins = $db->fetchAll(
                "SELECT email, full_name FROM users WHERE role = 'administrator' AND status = 'active'"
            );
            
            $alertsSent = 0;
            foreach ($lowAttendance as $student) {
                foreach ($admins as $admin) {
                    if (empty($admin['email'])) continue;
                    
                    $result = Email::sendLowAttendanceAlert(
                        $admin['email'],
                        $student['full_name'],
                        $student['student_number'],
                        $student['attendance_pct'],
                        $threshold
                    );
                    
                    if ($result) {
                        $alertsSent++;
                    }
                }
                echo "  - Alert for: {$student['full_name']} ({$student['attendance_pct']}%)\n";
            }
            
            echo "  - Total low attendance alerts sent: {$alertsSent}\n";
        } else {
            echo "  - No students below threshold ({$threshold}%)\n";
        }
    } else {
        echo "\nStep 2: Low attendance alerts disabled\n";
    }

    // =========================================
    // Step 3: Overdue Task Alerts
    // =========================================
    echo "\nStep 3: Checking for overdue tasks...\n";
    
    // Find overdue tasks
    $overdueTasks = $db->fetchAll(
        "SELECT t.*, u.email, u.full_name 
         FROM tasks t
         JOIN users u ON t.assigned_to = u.user_id
         WHERE t.due_date < ? 
         AND t.status NOT IN ('submitted', 'completed', 'overdue')",
        [$today]
    );

    $overdueCount = 0;
    foreach ($overdueTasks as $task) {
        // Mark as overdue
        $db->query("UPDATE tasks SET status = 'overdue' WHERE task_id = ?", [$task['task_id']]);
        
        // Notify Tutor
        $body = <<<HTML
<h2>Task Overdue Alert</h2>
<p>Dear <strong>{$task['full_name']}</strong>,</p>
<div class="alert alert-danger">
    <strong>Alert:</strong> The task <strong>{$task['title']}</strong> is now OVERDUE.
</div>
<p>Due Date: {$task['due_date']}</p>
<p>Please submit your work immediately or contact your administrator.</p>
<p style="text-align: center;">
    <a href="{$emailConfig['url']}/tutor/tasks/index.php" class="btn">View Task</a>
</p>
HTML;
        
        if (Email::send($task['email'], "Overdue Task: {$task['title']}", $body)) {
            $overdueCount++;
            echo "  - Overdue alert sent to: {$task['email']} for task '{$task['title']}'\n";
        }
    }
    echo "  - Total overdue alerts processed: {$overdueCount}\n";
    
    echo "\n===========================================\n";
    echo "Notifications completed: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    error_log("Daily notifications cron error: " . $e->getMessage());
    exit(1);
}

exit(0);
