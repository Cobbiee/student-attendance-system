<?php
/**
 * Application Configuration
 */

return [
    'name' => 'SAMS - Student Attendance Management System',
    'institution' => 'Nursing and Midwifery Training College, Dadiesoaba',
    'location' => 'Dadiesoaba, Ahafo Region',
    'motto' => 'Premiering Excellence with Knowledge & Care',
    'established' => '2015',
    'timezone' => 'Africa/Accra',
    'session_lifetime' => 30, // minutes
    'session_name' => 'SAMS_SESSION',
    'csrf_token_name' => 'csrf_token',
    
    // Security settings
    'lockout_attempts' => 5, // Maximum failed login attempts before lockout
    'lockout_duration' => 15, // Lockout duration in minutes
    'password_min_length' => 8,
    
    // Draft attendance settings
    'draft_expiration_days' => 7, // Days before draft attendance auto-deletes
    'draft_warning_days' => 2, // Days before expiration to send warning email
    
    'app_key' => getenv('APP_KEY') ?: 'base64:R0FNRVNBTVNBcHBLZXkyMDI1U2VjdXJlQXBwbGljYXRpb24=', // Set a fixed key in production via environment variable
    'debug' => getenv('APP_DEBUG') === 'true' ? true : (getenv('APP_DEBUG') === 'false' ? false : true), // Default to true if not set
    'url' => getenv('APP_URL') ?: (isset($_SERVER['HTTP_HOST']) ? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] : 'http://localhost'),
    'logo_path' => '/assets/images/logo.jpg',
    
    // Institutional branding colors (from logo)
    'colors' => [
        'primary_green' => '#2d5016',
        'brown' => '#8B4513',
        'gold' => '#FFD700',
        'white' => '#FFFFFF',
    ],
    
    // File upload settings
    'upload' => [
        'max_size' => 5242880, // 5MB in bytes
        'allowed_extensions' => ['csv', 'xlsx', 'xls'],
    ],
    
    // Pagination
    'pagination' => [
        'per_page' => 25,
    ],
    
    // Cache settings
    'cache' => [
        'enabled' => true,
        'default_ttl' => 300, // 5 minutes
        'dashboard_ttl' => 180, // 3 minutes for dashboard stats
    ],
];
