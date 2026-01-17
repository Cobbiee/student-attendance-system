<?php
/**
 * PHP Built-in Server Router
 * This script emulates Apache .htaccess rewrite rules for the local development server.
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

// 1. Serve static files if they exist
$publicDir = __DIR__ . '/public';
$file = $publicDir . $uri;

if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    // Let the server serve the file naturally
    return false;
}

// 2. Handle API Routes
// Redirect /api/v1/* to public/api/v1/router.php
if (strpos($uri, '/api/v1/') === 0) {
    $_SERVER['SCRIPT_NAME'] = '/api/v1/router.php';
    require $publicDir . '/api/v1/router.php';
    exit;
}

// 3. Handle Legacy Pages
// If it's a .php file, serve it
if (strpos($uri, '.php') !== false) {
    if (file_exists($publicDir . $uri)) {
        require $publicDir . $uri;
        exit;
    }
}

// 4. Default Fallback (Front Controller)
// Redirect everything else to index.php (Standard Monolith routing)
require $publicDir . '/index.php';
