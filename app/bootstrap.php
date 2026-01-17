<?php
/**
 * Application Bootstrap
 * Initializes the application and loads core dependencies
 */

// Define base path
define('BASE_PATH', dirname(__DIR__));

// Load config and configure session
$config = require BASE_PATH . '/config/app.php';
$sessionLifetimeSeconds = ($config['session_lifetime'] ?? 30) * 60;

// Configure PHP session settings BEFORE starting session
ini_set('session.gc_maxlifetime', $sessionLifetimeSeconds);
ini_set('session.cookie_lifetime', $sessionLifetimeSeconds);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', 1);

// Use secure cookies in production (HTTPS)
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', 1);
}

// Check if session is already active before starting
if (session_status() === PHP_SESSION_NONE) {
    session_name($config['session_name']);
    session_start();
}

// Regenerate session ID periodically to prevent fixation
if (!isset($_SESSION['session_created'])) {
    $_SESSION['session_created'] = time();
} elseif (time() - $_SESSION['session_created'] > 1800) {
    // Regenerate session ID every 30 minutes
    session_regenerate_id(true);
    $_SESSION['session_created'] = time();
}

// Set timezone
date_default_timezone_set($config['timezone']);

// Load Composer autoloader
require_once BASE_PATH . '/vendor/autoload.php';

// Error reporting based on debug mode
if ($config['debug'] && !defined('API_REQUEST')) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/storage/logs/error.log');
}

// Load helper classes
require_once BASE_PATH . '/app/Helpers/Database.php';
require_once BASE_PATH . '/app/Helpers/Auth.php';
require_once BASE_PATH . '/app/Helpers/Cache.php';
require_once BASE_PATH . '/app/Helpers/TwoFactor.php';
require_once BASE_PATH . '/app/Helpers/Email.php';
require_once BASE_PATH . '/app/Helpers/Performance.php';
require_once BASE_PATH . '/app/Helpers/RateLimiter.php';


// Start performance monitoring in debug mode
if ($config['debug']) {
    Performance::start();
}

// Autoload models
spl_autoload_register(function ($class) {
    $modelPath = BASE_PATH . '/app/Models/' . $class . '.php';
    if (file_exists($modelPath)) {
        require_once $modelPath;
    }
});

// Helper functions
function config($key, $default = null) {
    static $configs = [];
    
    $keys = explode('.', $key);
    $file = array_shift($keys);
    
    if (!isset($configs[$file])) {
        $configFile = BASE_PATH . "/config/{$file}.php";
        if (file_exists($configFile)) {
            $configs[$file] = require $configFile;
        } else {
            return $default;
        }
    }
    
    $value = $configs[$file];
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    
    return $value;
}

function view($template, $data = []) {
    extract($data);
    $templatePath = BASE_PATH . "/resources/views/{$template}.php";
    
    if (file_exists($templatePath)) {
        include $templatePath;
    } else {
        die("View not found: {$template}");
    }
}

function redirect($url) {
    header("Location: {$url}");
    exit;
}

function old($key, $default = '') {
    return $_SESSION['old'][$key] ?? $default;
}

function errors($key = null) {
    if ($key === null) {
        return $_SESSION['errors'] ?? [];
    }
    return $_SESSION['errors'][$key] ?? null;
}

function success() {
    return $_SESSION['success'] ?? null;
}

function clearFlashData() {
    unset($_SESSION['old'], $_SESSION['errors'], $_SESSION['success']);
}

function asset($path) {
    $relativePath = '/assets/' . ltrim($path, '/');
    $absolutePath = BASE_PATH . '/public' . $relativePath;
    
    // Check for minified version in production
    if (!config('debug', true)) {
        $minifiedRelative = '/assets/dist/' . ltrim($path, '/');
        $minifiedAbsolute = BASE_PATH . '/public' . $minifiedRelative;
        if (file_exists($minifiedAbsolute)) {
            $relativePath = $minifiedRelative;
            $absolutePath = $minifiedAbsolute;
        }
    }
    
    $version = '';
    if (file_exists($absolutePath)) {
        $version = '?v=' . filemtime($absolutePath);
    }
    
    return config('app.url') . $relativePath . $version;
}

function url($path = '') {
    return config('app.url') . '/' . ltrim($path, '/');
}

function csrf_field() {
    $token = Auth::generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function csrf_token() {
    return Auth::generateCsrfToken();
}

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags($data), ENT_QUOTES, 'UTF-8');
}

function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($datetime));
}
