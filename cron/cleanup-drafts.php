<?php
/**
 * Draft Attendance Cleanup Cron Job
 * 
 * This script should be run daily via cron job:
 * 0 2 * * * php /path/to/cron/cleanup-drafts.php >> /path/to/storage/logs/cron.log 2>&1
 * 
 * Functions:
 * 1. Delete expired draft attendance records
 * 2. Send warning emails to tutors with drafts about to expire
 * 3. Log all cleanup activities
 */

// Prevent direct browser access
if (php_sapi_name() !== 'cli' && !defined('CRON_ALLOWED')) {
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../app/bootstrap.php';

echo "===========================================\n";
echo "SAMS Draft Attendance Cleanup\n";
echo "Started: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

try {
    $db = Database::getInstance();
    $config = require BASE_PATH . '/config/app.php';
    $emailConfig = require BASE_PATH . '/config/email.php';
    
    $expirationDays = $config['draft_expiration_days'] ?? 7;
    $warningDays = $config['draft_warning_days'] ?? 2;
    
    echo "Configuration:\n";
    echo "  - Draft expiration: {$expirationDays} days\n";
    echo "  - Warning notification: {$warningDays} days before expiration\n";
    echo "  - Email notifications: " . ($emailConfig['enabled'] ? 'Enabled' : 'Disabled') . "\n\n";
    
    // Calculate cutoff dates
    $expirationCutoff = date('Y-m-d H:i:s', strtotime("-{$expirationDays} days"));
    $warningCutoff = date('Y-m-d H:i:s', strtotime("-" . ($expirationDays - $warningDays) . " days"));
    
    // =========================================
    // Step 1: Delete expired drafts
    // =========================================
    echo "Step 1: Deleting expired drafts...\n";
    
    // Get expired draft summary before deletion
    $expiredSummary = $db->fetchAll(
        "SELECT 
            ar.tutor_id,
            u.full_name as tutor_name,
            u.email as tutor_email,
            COUNT(*) as record_count,
            COUNT(DISTINCT CONCAT(ar.course_id, '-', ar.class_group_id, '-', ar.attendance_date)) as session_count
         FROM attendance_records ar
         JOIN users u ON ar.tutor_id = u.user_id
         WHERE ar.is_draft = TRUE AND ar.marked_at < ?
         GROUP BY ar.tutor_id, u.full_name, u.email",
        [$expirationCutoff]
    );
    
    if (!empty($expiredSummary)) {
        // Delete expired records
        $deletedCount = $db->execute(
            "DELETE FROM attendance_records WHERE is_draft = TRUE AND marked_at < ?",
            [$expirationCutoff]
        );
        
        echo "  - Deleted {$deletedCount} expired draft record(s)\n";
        
        // Log the deletion
        foreach ($expiredSummary as $summary) {
            $logMessage = "Auto-deleted {$summary['record_count']} expired draft records ({$summary['session_count']} sessions) for tutor: {$summary['tutor_name']}";
            
            $db->execute(
                "INSERT INTO system_logs (user_id, action_type, entity_type, action_description, ip_address, created_at) 
                 VALUES (NULL, 'delete', 'attendance_records', ?, 'CRON', CURRENT_TIMESTAMP)",
                [$logMessage]
            );
            
            echo "  - {$summary['tutor_name']}: {$summary['record_count']} records deleted\n";
        }
    } else {
        echo "  - No expired drafts to delete\n";
    }
    
    // =========================================
    // Step 2: Send warning emails
    // =========================================
    echo "\nStep 2: Sending expiration warnings...\n";
    
    if ($emailConfig['enabled'] && !empty($emailConfig['notifications']['draft_expiration_warnings'])) {
        // Get drafts about to expire (not already in expiration period)
        $warningDrafts = $db->fetchAll(
            "SELECT 
                ar.tutor_id,
                u.full_name as tutor_name,
                u.email as tutor_email,
                COUNT(DISTINCT CONCAT(ar.course_id, '-', ar.class_group_id, '-', ar.attendance_date)) as session_count
             FROM attendance_records ar
             JOIN users u ON ar.tutor_id = u.user_id
             WHERE ar.is_draft = TRUE 
             AND ar.marked_at < ? 
             AND ar.marked_at >= ?
             GROUP BY ar.tutor_id, u.full_name, u.email",
            [$warningCutoff, $expirationCutoff]
        );
        
        $emailsSent = 0;
        foreach ($warningDrafts as $draft) {
            if (!empty($draft['tutor_email'])) {
                $result = Email::sendDraftExpirationWarning(
                    $draft['tutor_email'],
                    $draft['tutor_name'],
                    $draft['session_count'],
                    $warningDays
                );
                
                if ($result) {
                    $emailsSent++;
                    echo "  - Warning email sent to: {$draft['tutor_email']}\n";
                } else {
                    echo "  - Failed to send email to: {$draft['tutor_email']} - " . Email::getLastError() . "\n";
                }
            }
        }
        
        echo "  - Total warning emails sent: {$emailsSent}\n";
    } else {
        echo "  - Email notifications disabled, skipping warnings\n";
    }
    
    // =========================================
    // Step 3: Generate summary report
    // =========================================
    echo "\nStep 3: Summary Report\n";
    
    // Get current draft statistics
    $remainingDrafts = $db->fetchOne(
        "SELECT 
            COUNT(*) as total_records,
            COUNT(DISTINCT tutor_id) as total_tutors,
            COUNT(DISTINCT CONCAT(course_id, '-', class_group_id, '-', attendance_date)) as total_sessions
         FROM attendance_records
         WHERE is_draft = TRUE"
    );
    
    echo "  - Remaining draft records: " . ($remainingDrafts['total_records'] ?? 0) . "\n";
    echo "  - Remaining draft sessions: " . ($remainingDrafts['total_sessions'] ?? 0) . "\n";
    echo "  - Tutors with drafts: " . ($remainingDrafts['total_tutors'] ?? 0) . "\n";
    
    // Get drafts by age
    $draftsByAge = $db->fetchAll(
        "SELECT 
            CASE 
                WHEN marked_at >= CURRENT_TIMESTAMP - INTERVAL '1 day' THEN 'Today'
                WHEN marked_at >= CURRENT_TIMESTAMP - INTERVAL '3 days' THEN '1-3 days'
                WHEN marked_at >= CURRENT_TIMESTAMP - INTERVAL '7 days' THEN '4-7 days'
                ELSE 'Over 7 days'
            END as age_group,
            COUNT(*) as count
         FROM attendance_records
         WHERE is_draft = TRUE
         GROUP BY age_group
         ORDER BY count DESC"
    );
    
    if (!empty($draftsByAge)) {
        echo "\n  Draft age distribution:\n";
        foreach ($draftsByAge as $age) {
            echo "    - {$age['age_group']}: {$age['count']} records\n";
        }
    }
    
    echo "\n===========================================\n";
    echo "Cleanup completed: " . date('Y-m-d H:i:s') . "\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    
    // Log error
    error_log("Draft cleanup cron error: " . $e->getMessage());
    
    exit(1);
}

exit(0);
