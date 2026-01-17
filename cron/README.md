# SAMS Cron Jobs

This directory contains scheduled tasks for the Student Attendance Management System.

## Available Cron Jobs

### 1. cleanup-drafts.php
Automatically deletes expired draft attendance records and sends warning emails.

**Recommended Schedule:** Daily at 2:00 AM
```bash
0 2 * * * php /path/to/cron/cleanup-drafts.php >> /path/to/storage/logs/cron.log 2>&1
```

**Functions:**
- Deletes draft attendance records older than configured expiration period (default: 7 days)
- Sends warning emails to tutors with drafts about to expire
- Logs all cleanup activities to system_logs table

**Configuration (config/app.php):**
```php
'draft_expiration_days' => 7,  // Days before auto-delete
'draft_warning_days' => 2,      // Days before expiration to warn
```

### 2. daily-notifications.php
Sends daily email notifications for attendance reminders and alerts.

**Recommended Schedule:** Daily at 9:00 AM (or configured time)
```bash
0 9 * * * php /path/to/cron/daily-notifications.php >> /path/to/storage/logs/cron.log 2>&1
```

**Functions:**
- Sends attendance reminders to tutors with pending classes for the day
- Sends low attendance alerts to administrators for students below threshold

**Configuration (config/email.php):**
```php
'notifications' => [
    'attendance_reminders' => true,
    'attendance_reminder_time' => '09:00',
    'low_attendance_alerts' => true,
    'low_attendance_threshold' => 75,
]
```

## Setup Instructions

### Linux/Mac (crontab)
```bash
# Edit crontab
crontab -e

# Add the following lines:
0 2 * * * php /var/www/sams/cron/cleanup-drafts.php >> /var/www/sams/storage/logs/cron.log 2>&1
0 9 * * * php /var/www/sams/cron/daily-notifications.php >> /var/www/sams/storage/logs/cron.log 2>&1
```

### Windows (Task Scheduler)
1. Open Task Scheduler
2. Create a Basic Task for each cron job
3. Set trigger to daily at the appropriate time
4. Action: Start a program
   - Program: `php`
   - Arguments: `C:\path\to\sams\cron\cleanup-drafts.php`

### Testing
Run manually to test:
```bash
php cron/cleanup-drafts.php
php cron/daily-notifications.php
```

## Logging
All cron job output is logged to:
- Console output (when run manually)
- `storage/logs/cron.log` (when run via cron)
- `system_logs` database table (for audit trail)

## Troubleshooting

### Email not sending
1. Check email configuration in `config/email.php`
2. Ensure `enabled` is set to `true`
3. Verify SMTP credentials
4. Check `storage/logs/error.log` for errors

### Drafts not being deleted
1. Verify `draft_expiration_days` setting
2. Check database connectivity
3. Ensure `is_draft` column exists in `attendance_records` table

### Permission errors
Ensure the PHP process has:
- Read access to application files
- Write access to `storage/logs/` directory
- Database connection permissions
