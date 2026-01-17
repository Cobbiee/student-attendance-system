<?php
/**
 * Email Helper Class
 * SMTP-based email sending with template support
 * Provides secure, authenticated email functionality for the system
 */

class Email
{
    private static $config = null;
    private static $appConfig = null;
    private static $lastError = '';
    
    /**
     * Initialize email configuration
     */
    private static function init()
    {
        if (self::$config === null) {
            self::$config = self::getConfig();
        }
        if (self::$appConfig === null) {
            $appConfigFile = BASE_PATH . '/config/app.php';
            self::$appConfig = file_exists($appConfigFile) ? require $appConfigFile : [];
        }
    }
    
    /**
     * Get email configuration from config file
     */
    private static function getConfig()
    {
        $configFile = BASE_PATH . '/config/email.php';
        
        if (file_exists($configFile)) {
            return require $configFile;
        }
        
        // Default configuration
        return [
            'enabled' => false,
            'driver' => 'smtp',
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => '',
            'password' => '',
            'from_address' => 'noreply@sams.edu',
            'from_name' => 'SAMS - Student Attendance',
            'reply_to' => '',
            'timeout' => 30,
            'debug' => false,
        ];
    }
    
    /**
     * Reload configuration (useful after settings change)
     */
    public static function reloadConfig()
    {
        self::$config = null;
        self::$appConfig = null;
        self::init();
    }
    
    /**
     * Check if email system is enabled and configured
     */
    public static function isEnabled()
    {
        self::init();
        return !empty(self::$config['enabled']) 
            && !empty(self::$config['host'])
            && !empty(self::$config['username']);
    }
    
    /**
     * Get the last error message
     */
    public static function getLastError()
    {
        return self::$lastError;
    }
    
    /**
     * Safely escape HTML content for email templates
     */
    private static function escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Get application URL from config
     */
    private static function getAppUrl()
    {
        self::init();
        return rtrim(self::$appConfig['url'] ?? 'http://localhost', '/');
    }
    
    /**
     * Send an email using SMTP
     * 
     * @param string|array $to Recipient email address(es)
     * @param string $subject Email subject
     * @param string $body Email body (HTML supported)
     * @param array $options Additional options (cc, bcc, attachments, etc.)
     * @return bool Success status
     */
    public static function send($to, $subject, $body, array $options = [])
    {
        self::init();
        self::$lastError = '';
        
        // Validate recipient email(s)
        $recipients = is_array($to) ? $to : [$to];
        foreach ($recipients as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                self::$lastError = "Invalid email address: {$email}";
                self::logEmail($to, $subject, false, self::$lastError);
                return false;
            }
        }
        
        if (!self::isEnabled()) {
            self::$lastError = 'Email system is not enabled or configured.';
            self::logEmail($to, $subject, false, self::$lastError);
            return false;
        }
        
        try {
            $result = self::sendViaSMTP($to, $subject, $body, $options);
            
            if ($result) {
                self::logEmail($to, $subject, true);
                return true;
            } else {
                self::logEmail($to, $subject, false, self::$lastError);
                return false;
            }
        } catch (Exception $e) {
            self::$lastError = $e->getMessage();
            self::logEmail($to, $subject, false, $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email via SMTP socket connection
     */
    private static function sendViaSMTP($to, $subject, $body, array $options = [])
    {
        $config = self::$config;
        
        // Escape subject for headers
        $subject = self::encodeHeader($subject);
        
        $headers = [];
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: text/html; charset=UTF-8";
        $headers[] = "From: " . self::encodeHeader($config['from_name']) . " <{$config['from_address']}>";
        
        if (!empty($config['reply_to'])) {
            $headers[] = "Reply-To: {$config['reply_to']}";
        }
        
        if (!empty($options['cc'])) {
            $ccList = is_array($options['cc']) ? implode(', ', $options['cc']) : $options['cc'];
            $headers[] = "Cc: {$ccList}";
        }
        
        if (!empty($options['bcc'])) {
            $bccList = is_array($options['bcc']) ? implode(', ', $options['bcc']) : $options['bcc'];
            $headers[] = "Bcc: {$bccList}";
        }
        
        $headers[] = "X-Mailer: SAMS/1.0";
        $headers[] = "X-Priority: 3";
        $headers[] = "Date: " . date('r');
        $headers[] = "Message-ID: <" . uniqid('sams_', true) . "@" . self::getHostname() . ">";
        
        // Wrap body in HTML template
        $htmlBody = self::wrapInTemplate($body, $subject);
        
        // Try SMTP first
        if ($config['driver'] === 'smtp' && !empty($config['host'])) {
            return self::smtpSend($to, $subject, $htmlBody, $headers, $config);
        }
        
        // Fallback to PHP mail()
        $toList = is_array($to) ? implode(', ', $to) : $to;
        return @mail($toList, $subject, $htmlBody, implode("\r\n", $headers));
    }
    
    /**
     * Encode header value for non-ASCII characters
     */
    private static function encodeHeader($value)
    {
        if (preg_match('/[^\x20-\x7E]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }
    
    /**
     * Get hostname safely
     */
    private static function getHostname()
    {
        $hostname = @gethostname();
        return $hostname ?: 'localhost';
    }
    
    /**
     * Send via direct SMTP connection
     */
    private static function smtpSend($to, $subject, $body, $headers, $config)
    {
        $port = (int)($config['port'] ?? 587);
        $host = $config['host'];
        $timeout = (int)($config['timeout'] ?? 30);
        
        // Use SSL prefix if encryption is ssl
        if (($config['encryption'] ?? '') === 'ssl') {
            $host = 'ssl://' . $host;
        }
        
        // Open socket connection
        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        
        if (!$socket) {
            self::$lastError = "Could not connect to SMTP server {$host}:{$port} - {$errstr} ({$errno})";
            return false;
        }
        
        // Set socket timeout
        stream_set_timeout($socket, $timeout);
        
        try {
            // Read server greeting
            $greeting = self::smtpGetResponse($socket);
            if (empty($greeting)) {
                throw new Exception("No response from SMTP server");
            }
            
            $hostname = self::getHostname();
            
            // EHLO command
            self::smtpCommand($socket, "EHLO {$hostname}");
            
            // STARTTLS if using TLS encryption
            if (($config['encryption'] ?? '') === 'tls') {
                self::smtpCommand($socket, "STARTTLS");
                
                // Enable TLS encryption - use compatible crypto method
                $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                
                $cryptoEnabled = @stream_socket_enable_crypto($socket, true, $cryptoMethod);
                if (!$cryptoEnabled) {
                    throw new Exception("Failed to enable TLS encryption");
                }
                
                // Re-send EHLO after TLS
                self::smtpCommand($socket, "EHLO {$hostname}");
            }
            
            // AUTH LOGIN if credentials provided
            if (!empty($config['username']) && !empty($config['password'])) {
                $authResponse = self::smtpCommand($socket, "AUTH LOGIN", ['334']);
                
                // Send username (base64 encoded)
                self::smtpCommand($socket, base64_encode($config['username']), ['334']);
                
                // Send password (base64 encoded)
                self::smtpCommand($socket, base64_encode($config['password']), ['235']);
            }
            
            // MAIL FROM
            self::smtpCommand($socket, "MAIL FROM:<{$config['from_address']}>");
            
            // RCPT TO for each recipient
            $recipients = is_array($to) ? $to : [$to];
            foreach ($recipients as $recipient) {
                $recipient = trim($recipient);
                if (!empty($recipient)) {
                    self::smtpCommand($socket, "RCPT TO:<{$recipient}>");
                }
            }
            
            // DATA command
            self::smtpCommand($socket, "DATA", ['354']);
            
            // Prepare message with headers
            $toList = is_array($to) ? implode(', ', $to) : $to;
            $message = implode("\r\n", $headers) . "\r\n";
            $message .= "To: {$toList}\r\n";
            $message .= "Subject: {$subject}\r\n";
            $message .= "\r\n";
            
            // Handle dots at beginning of lines (SMTP transparency)
            $bodyLines = explode("\n", str_replace("\r\n", "\n", $body));
            foreach ($bodyLines as &$line) {
                if (isset($line[0]) && $line[0] === '.') {
                    $line = '.' . $line;
                }
            }
            $message .= implode("\r\n", $bodyLines);
            
            // End data with <CRLF>.<CRLF>
            fwrite($socket, $message . "\r\n.\r\n");
            
            // Check response to DATA content
            $dataResponse = self::smtpGetResponse($socket);
            $dataCode = substr($dataResponse, 0, 3);
            if ($dataCode !== '250') {
                throw new Exception("SMTP Error after DATA: {$dataResponse}");
            }
            
            // QUIT
            fwrite($socket, "QUIT\r\n");
            
            fclose($socket);
            return true;
            
        } catch (Exception $e) {
            if (is_resource($socket)) {
                @fwrite($socket, "QUIT\r\n");
                @fclose($socket);
            }
            self::$lastError = $e->getMessage();
            return false;
        }
    }
    
    /**
     * Send SMTP command and validate response
     * 
     * @param resource $socket Socket connection
     * @param string $command SMTP command to send
     * @param array $expectedCodes Expected response codes (default: 2xx, 3xx)
     * @return string Server response
     * @throws Exception on error
     */
    private static function smtpCommand($socket, $command, $expectedCodes = [])
    {
        fwrite($socket, $command . "\r\n");
        $response = self::smtpGetResponse($socket);
        
        if (empty($response)) {
            throw new Exception("Empty response from SMTP server");
        }
        
        $code = substr($response, 0, 3);
        
        // If specific codes expected, check against them
        if (!empty($expectedCodes)) {
            if (!in_array($code, $expectedCodes)) {
                throw new Exception("SMTP Error: Expected " . implode('/', $expectedCodes) . ", got: {$response}");
            }
        } else {
            // Default: accept 2xx and 3xx responses
            if (!in_array($code[0], ['2', '3'])) {
                throw new Exception("SMTP Error: {$response}");
            }
        }
        
        return $response;
    }
    
    /**
     * Get SMTP response with timeout handling
     */
    private static function smtpGetResponse($socket)
    {
        $response = '';
        $maxAttempts = 100; // Prevent infinite loop
        $attempts = 0;
        
        while ($attempts < $maxAttempts) {
            $line = @fgets($socket, 515);
            
            if ($line === false) {
                // Check for timeout
                $info = stream_get_meta_data($socket);
                if ($info['timed_out']) {
                    throw new Exception("SMTP connection timed out");
                }
                break;
            }
            
            $response .= $line;
            
            // Multi-line responses have '-' after code, last line has ' '
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
            
            $attempts++;
        }
        
        return trim($response);
    }
    
    /**
     * Wrap email body in HTML template
     */
    private static function wrapInTemplate($body, $subject)
    {
        self::init();
        $institutionName = self::escape(self::$appConfig['institution'] ?? 'SAMS');
        $year = date('Y');
        $subjectEscaped = self::escape($subject);
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{$subjectEscaped}</title>
    <!--[if mso]>
    <style type="text/css">
        body, table, td {font-family: Arial, Helvetica, sans-serif !important;}
    </style>
    <![endif]-->
    <style>
        /* Reset styles */
        body, table, td, p, a, li, blockquote {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        img {
            -ms-interpolation-mode: bicubic;
        }
        /* Main styles */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
            color: #333333;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            width: 100% !important;
            height: 100% !important;
        }
        .email-wrapper {
            width: 100%;
            background-color: #f5f5f5;
            padding: 20px 0;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .email-header {
            background: linear-gradient(135deg, #2d5016 0%, #3d6b1e 100%);
            color: #ffffff;
            padding: 24px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
            color: #ffffff;
        }
        .email-header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
            color: #ffffff;
        }
        .email-body {
            padding: 32px 24px;
            color: #333333;
        }
        .email-body h2 {
            color: #2d5016;
            margin-top: 0;
        }
        .email-body p {
            margin: 0 0 16px 0;
        }
        .email-body ul, .email-body ol {
            margin: 0 0 16px 0;
            padding-left: 24px;
        }
        .email-body li {
            margin-bottom: 8px;
        }
        .email-footer {
            background: #f8f9fa;
            padding: 20px 24px;
            text-align: center;
            font-size: 12px;
            color: #666666;
            border-top: 1px solid #e9ecef;
        }
        .email-footer p {
            margin: 4px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #2d5016;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            margin: 16px 0;
        }
        .btn:hover {
            background-color: #3d6b1e;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin: 16px 0;
        }
        .alert-warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
        .alert-info {
            background-color: #e7f3ff;
            border: 1px solid #0ea5e9;
            color: #0369a1;
        }
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
        }
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        /* Responsive */
        @media only screen and (max-width: 620px) {
            .email-container {
                width: 100% !important;
                margin: 0 !important;
                border-radius: 0 !important;
            }
            .email-body {
                padding: 24px 16px !important;
            }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
            <tr>
                <td align="center" style="padding: 20px;">
                    <div class="email-container">
                        <div class="email-header">
                            <h1>SAMS</h1>
                            <p>Student Attendance Management System</p>
                        </div>
                        <div class="email-body">
                            {$body}
                        </div>
                        <div class="email-footer">
                            <p>&copy; {$year} {$institutionName}</p>
                            <p>This is an automated message. Please do not reply directly to this email.</p>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;
    }
    
    /**
     * Log email activity to system logs
     */
    private static function logEmail($to, $subject, $success, $error = null)
    {
        try {
            $toDisplay = is_array($to) ? implode(', ', $to) : $to;
            $subjectSafe = substr($subject, 0, 100); // Truncate long subjects
            
            $description = $success 
                ? "Email sent to {$toDisplay}: {$subjectSafe}"
                : "Email failed to {$toDisplay}: {$subjectSafe} - Error: " . substr($error ?? 'Unknown', 0, 200);
            
            // Use 'export' action type which is valid in the system_logs enum
            Auth::logAction(
                'export',
                'email',
                null,
                $description
            );
        } catch (Exception $e) {
            // Fallback to error log if database logging fails
            error_log("Email log failed: " . $e->getMessage());
            error_log("Original email: to={$toDisplay}, subject={$subject}, success=" . ($success ? 'yes' : 'no'));
        }
    }
    
    /**
     * Send attendance reminder email
     */
    public static function sendAttendanceReminder($tutorEmail, $tutorName, $courses)
    {
        $appUrl = self::getAppUrl();
        $tutorNameSafe = self::escape($tutorName);
        
        $courseList = '';
        foreach ($courses as $course) {
            $courseCode = self::escape($course['course_code'] ?? '');
            $courseName = self::escape($course['course_name'] ?? '');
            $classGroup = self::escape($course['class_group_name'] ?? '');
            $courseList .= "<li><strong>{$courseCode}</strong> - {$courseName} ({$classGroup})</li>";
        }
        
        $body = <<<HTML
<h2>Attendance Reminder</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<p>This is a friendly reminder that you have pending attendance to mark for the following courses today:</p>
<ul>
{$courseList}
</ul>
<p>Please log in to the system and mark attendance at your earliest convenience.</p>
<div class="alert alert-warning">
    <strong>Note:</strong> Attendance records are automatically locked after the configured period.
</div>
<p style="text-align: center;">
    <a href="{$appUrl}/tutor/attendance/mark.php" class="btn">Mark Attendance Now</a>
</p>
HTML;
        
        return self::send($tutorEmail, 'Attendance Reminder - Action Required', $body);
    }
    
    /**
     * Send draft expiration warning email
     */
    public static function sendDraftExpirationWarning($tutorEmail, $tutorName, $draftCount, $expirationDays)
    {
        $appUrl = self::getAppUrl();
        $tutorNameSafe = self::escape($tutorName);
        $draftCountSafe = (int)$draftCount;
        $expirationDaysSafe = (int)$expirationDays;
        
        $body = <<<HTML
<h2>Draft Attendance Expiration Warning</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<div class="alert alert-warning">
    <strong>Warning:</strong> You have <strong>{$draftCountSafe} draft attendance record(s)</strong> that will expire in <strong>{$expirationDaysSafe} day(s)</strong>.
</div>
<p>Draft attendance records that are not finalized will be automatically deleted according to system policy.</p>
<p>Please log in to the system and complete your draft attendance records to avoid data loss.</p>
<p style="text-align: center;">
    <a href="{$appUrl}/tutor/attendance/drafts.php" class="btn">Complete Drafts Now</a>
</p>
HTML;
        
        return self::send($tutorEmail, 'Draft Attendance Expiring Soon - Action Required', $body);
    }
    
    /**
     * Send low attendance alert email
     */
    public static function sendLowAttendanceAlert($adminEmail, $studentName, $studentNumber, $attendancePercentage, $threshold)
    {
        $appUrl = self::getAppUrl();
        $studentNameSafe = self::escape($studentName);
        $studentNumberSafe = self::escape($studentNumber);
        $attendancePctSafe = number_format((float)$attendancePercentage, 1);
        $thresholdSafe = number_format((float)$threshold, 1);
        
        $body = <<<HTML
<h2>Low Attendance Alert</h2>
<div class="alert alert-danger">
    <strong>Alert:</strong> A student has fallen below the minimum attendance threshold.
</div>
<table style="width: 100%; border-collapse: collapse; margin: 16px 0;">
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #ddd; width: 40%;"><strong>Student Name:</strong></td>
        <td style="padding: 12px; border-bottom: 1px solid #ddd;">{$studentNameSafe}</td>
    </tr>
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #ddd;"><strong>Student Number:</strong></td>
        <td style="padding: 12px; border-bottom: 1px solid #ddd;">{$studentNumberSafe}</td>
    </tr>
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #ddd;"><strong>Current Attendance:</strong></td>
        <td style="padding: 12px; border-bottom: 1px solid #ddd; color: #dc3545;"><strong>{$attendancePctSafe}%</strong></td>
    </tr>
    <tr>
        <td style="padding: 12px;"><strong>Minimum Required:</strong></td>
        <td style="padding: 12px;">{$thresholdSafe}%</td>
    </tr>
</table>
<p>Please review this student's attendance record and take appropriate action.</p>
<p style="text-align: center;">
    <a href="{$appUrl}/admin/reports.php" class="btn">View Reports</a>
</p>
HTML;
        
        return self::send($adminEmail, "Low Attendance Alert: {$studentNameSafe}", $body);
    }
    
    /**
     * Send welcome email to new user
     */
    public static function sendWelcomeEmail($userEmail, $userName, $role, $tempPassword = null)
    {
        $appUrl = self::getAppUrl();
        $userNameSafe = self::escape($userName);
        $userEmailSafe = self::escape($userEmail);
        $roleDisplay = self::escape(ucfirst($role));
        $passwordSection = '';
        
        if ($tempPassword) {
            // Note: Password shown in plain text intentionally for initial setup
            $tempPasswordSafe = self::escape($tempPassword);
            $passwordSection = <<<HTML
<div class="alert alert-info">
    <strong>Your temporary credentials:</strong><br>
    Email: {$userEmailSafe}<br>
    Password: {$tempPasswordSafe}
</div>
<p><strong>Important:</strong> Please change your password immediately after your first login for security purposes.</p>
HTML;
        }
        
        $dashboardUrl = ($role === 'administrator') 
            ? "{$appUrl}/admin/dashboard.php" 
            : "{$appUrl}/tutor/dashboard.php";
        
        $body = <<<HTML
<h2>Welcome to SAMS!</h2>
<p>Dear <strong>{$userNameSafe}</strong>,</p>
<p>Welcome to the Student Attendance Management System (SAMS). Your account has been created with the role of <strong>{$roleDisplay}</strong>.</p>
{$passwordSection}
<p>As a {$roleDisplay}, you can:</p>
<ul>
    <li>Access the {$roleDisplay} dashboard</li>
    <li>View and manage your assigned tasks</li>
    <li>Access reports and system features</li>
</ul>
<p style="text-align: center;">
    <a href="{$dashboardUrl}" class="btn">Login to SAMS</a>
</p>
<p>If you have any questions, please contact your system administrator.</p>
HTML;
        
        return self::send($userEmail, 'Welcome to SAMS - Account Created', $body);
    }
    
    /**
     * Send password reset email
     */
    public static function sendPasswordResetEmail($userEmail, $userName, $resetToken)
    {
        $appUrl = self::getAppUrl();
        $userNameSafe = self::escape($userName);
        $resetTokenSafe = self::escape($resetToken);
        
        $body = <<<HTML
<h2>Password Reset Request</h2>
<p>Dear <strong>{$userNameSafe}</strong>,</p>
<p>We received a request to reset your password for your SAMS account.</p>
<p>Your password reset code is:</p>
<div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
    <code style="font-size: 24px; font-weight: bold; letter-spacing: 4px; color: #2d5016;">{$resetTokenSafe}</code>
</div>
<p>This code will expire in <strong>1 hour</strong>.</p>
<div class="alert alert-warning">
    <strong>Security Notice:</strong> If you did not request this password reset, please ignore this email or contact your administrator immediately.
</div>
<p style="text-align: center;">
    <a href="{$appUrl}/reset-password.php" class="btn">Reset Password</a>
</p>
HTML;
        
        return self::send($userEmail, 'Password Reset Request - SAMS', $body);
    }
    
    /**
     * Send test email to verify configuration
     */
    public static function sendTestEmail($to)
    {
        $timestamp = date('Y-m-d H:i:s T');
        $serverInfo = self::escape(php_uname('n'));
        
        $body = <<<HTML
<h2>Test Email</h2>
<div class="alert alert-success">
    <strong>Success!</strong> Your email configuration is working correctly.
</div>
<p>This is a test email sent from the Student Attendance Management System (SAMS).</p>
<p>If you received this email, your SMTP settings are configured properly.</p>
<table style="width: 100%; border-collapse: collapse; margin: 16px 0; background: #f8f9fa; border-radius: 6px;">
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;"><strong>Sent at:</strong></td>
        <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">{$timestamp}</td>
    </tr>
    <tr>
        <td style="padding: 12px;"><strong>Server:</strong></td>
        <td style="padding: 12px;">{$serverInfo}</td>
    </tr>
</table>
<p>You can now enable email notifications in the system settings.</p>
HTML;
        
        return self::send($to, 'SAMS Email Configuration Test', $body);
    }
    
    /**
     * Send correction status update email
     */
    public static function sendCorrectionStatusEmail($tutorEmail, $tutorName, $studentName, $courseCode, $status, $remarks)
    {
        $appUrl = self::getAppUrl();
        $tutorNameSafe = self::escape($tutorName);
        $studentNameSafe = self::escape($studentName);
        $courseCodeSafe = self::escape($courseCode);
        $statusSafe = ucfirst(self::escape($status));
        $remarksSafe = self::escape($remarks);
        
        $statusColor = ($status === 'approved') ? '#28a745' : '#dc3545';
        
        $body = <<<HTML
<h2>Correction Request Update</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<p>Your correction request for <strong>{$studentNameSafe}</strong> in course <strong>{$courseCodeSafe}</strong> has been:</p>
<div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 6px; margin: 20px 0;">
    <h3 style="color: {$statusColor}; margin: 0;">{$statusSafe}</h3>
</div>
<p><strong>Admin Remarks:</strong><br>{$remarksSafe}</p>
<p style="text-align: center;">
    <a href="{$appUrl}/tutor/requests/index.php" class="btn">View Details</a>
</p>
HTML;
        
        return self::send($tutorEmail, "Correction Request {$statusSafe} - {$courseCodeSafe}", $body);
    }

    /**
     * Send task assignment notification
     */
    public static function sendTaskAssignmentNotification($tutorEmail, $tutorName, $taskTitle, $dueDate, $priority)
    {
        $appUrl = self::getAppUrl();
        $tutorNameSafe = self::escape($tutorName);
        $taskTitleSafe = self::escape($taskTitle);
        $dueDateSafe = self::escape($dueDate);
        $prioritySafe = ucfirst(self::escape($priority));
        
        $body = <<<HTML
<h2>New Task Assigned</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<p>You have been assigned a new task:</p>
<div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 15px 0;">
    <p><strong>Task:</strong> {$taskTitleSafe}</p>
    <p><strong>Due Date:</strong> {$dueDateSafe}</p>
    <p><strong>Priority:</strong> {$prioritySafe}</p>
</div>
<p>Please log in to the system to view full details and acknowledge receipt.</p>
<p style="text-align: center;">
    <a href="{$appUrl}/tutor/tasks/index.php" class="btn">View Task</a>
</p>
HTML;
        
        return self::send($tutorEmail, "New Task Assignment: {$taskTitleSafe}", $body);
    }

    /**
     * Send submission receipt
     */
    public static function sendSubmissionReceipt($tutorEmail, $tutorName, $taskTitle)
    {
        $tutorNameSafe = self::escape($tutorName);
        $taskTitleSafe = self::escape($taskTitle);
        $timestamp = date('Y-m-d H:i:s');
        
        $body = <<<HTML
<h2>Submission Received</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<p>This email confirms that we have received your submission for the task: <strong>{$taskTitleSafe}</strong>.</p>
<p><strong>Received at:</strong> {$timestamp}</p>
<p>The administrator will review your work and provide feedback shortly.</p>
HTML;
        
        return self::send($tutorEmail, "Submission Receipt: {$taskTitleSafe}", $body);
    }

    /**
     * Send feedback notification
     */
    public static function sendFeedbackNotification($tutorEmail, $tutorName, $taskTitle, $status, $feedback)
    {
        $appUrl = self::getAppUrl();
        $tutorNameSafe = self::escape($tutorName);
        $taskTitleSafe = self::escape($taskTitle);
        $statusSafe = ucfirst(self::escape($status));
        $feedbackSafe = self::escape($feedback);
        
        $body = <<<HTML
<h2>Task Feedback</h2>
<p>Dear <strong>{$tutorNameSafe}</strong>,</p>
<p>The administrator has reviewed your submission for <strong>{$taskTitleSafe}</strong>.</p>
<p><strong>Status:</strong> {$statusSafe}</p>
<p><strong>Feedback:</strong></p>
<blockquote style="background: #f8f9fa; padding: 10px; border-left: 4px solid #2d5016; margin: 10px 0;">
    {$feedbackSafe}
</blockquote>
<p style="text-align: center;">
    <a href="{$appUrl}/tutor/tasks/index.php" class="btn">View Details</a>
</p>
HTML;
        
        return self::send($tutorEmail, "Task Feedback: {$taskTitleSafe}", $body);
    }
}
