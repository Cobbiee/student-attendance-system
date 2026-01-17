<?php
/**
 * Email Configuration
 * SMTP settings for sending system emails
 * 
 * For Gmail: Use App Password (not regular password)
 * https://support.google.com/accounts/answer/185833
 */

return [
    // Enable/disable email functionality
    'enabled' => false, // Set to true when configured
    
    // Mail driver: 'smtp' or 'mail' (PHP mail function)
    'driver' => 'smtp',
    
    // SMTP Server Settings
    'host' => 'smtp.gmail.com', // Gmail: smtp.gmail.com, Outlook: smtp.office365.com
    'port' => 587,              // TLS: 587, SSL: 465
    'encryption' => 'tls',      // 'tls' or 'ssl'
    
    // SMTP Authentication
    'username' => '', // Your email address
    'password' => '', // App password (not regular password for Gmail)
    
    // Sender Information
    'from_address' => 'noreply@sams.edu',
    'from_name' => 'SAMS - Student Attendance',
    'reply_to' => '', // Optional reply-to address
    
    // Connection Settings
    'timeout' => 30, // Connection timeout in seconds
    
    // Debug mode (logs detailed SMTP conversation)
    'debug' => false,
    
    // Notification Settings
    'notifications' => [
        // Send attendance reminders to tutors
        'attendance_reminders' => true,
        'attendance_reminder_time' => '09:00', // Time to send daily reminders
        
        // Send draft expiration warnings
        'draft_expiration_warnings' => true,
        'draft_warning_days_before' => 2, // Days before expiration to warn
        
        // Send low attendance alerts
        'low_attendance_alerts' => true,
        'low_attendance_threshold' => 75, // Percentage
        
        // Send welcome emails to new users
        'welcome_emails' => true,
        
        // Send password reset emails
        'password_reset_emails' => true,
    ],
    
    // Rate limiting (emails per hour)
    'rate_limit' => 100,
    
    // Queue settings (for future implementation)
    'queue' => [
        'enabled' => false,
        'driver' => 'database', // 'database' or 'redis'
        'retry_after' => 300, // Retry failed emails after 5 minutes
        'max_retries' => 3,
    ],
];
