<?php
/**
 * API Router
 * Routes requests to appropriate controllers based on URI
 */

// Disable error display in output to prevent HTML error injection into JSON
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Prevent bootstrap from enabling display_errors if debug is true in config
// We'll define a constant that bootstrap can check, or just re-disable it after require
define('API_REQUEST', true);

require_once __DIR__ . '/../../../app/bootstrap.php';

// Force disable display_errors again in case bootstrap enabled it
ini_set('display_errors', 0);

// Set JSON Response Header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Output Buffering to catch unexpected output
ob_start();

// Register Global Shutdown Handler to catch Fatal Errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        // Clear any partial output (HTML/Garbage)
        if (ob_get_length()) ob_clean();
        
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Critical Server Error',
            'debug' => $error['message'] . ' in ' . $error['file'] . ':' . $error['line']
        ]);
    }
});

// Handle Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse URI
$requestUri = $_SERVER['REQUEST_URI'];
// Handle query strings
$requestUri = explode('?', $requestUri)[0];

// Detect if we are in the built-in server environment (where rewrites might be manual)
// The built-in PHP server doesn't support .htaccess rewrites out of the box unless routed via a script.
// If the user is hitting /api/v1/auth/login directly, the PHP server might serve this file if we configured the routing correctly.

$basePath = '/api/v1';
if (strpos($requestUri, $basePath) !== false) {
    $path = substr($requestUri, strpos($requestUri, $basePath) + strlen($basePath));
} else {
    $path = $requestUri;
}

$parts = explode('/', trim($path, '/'));

$resource = $parts[0] ?? '';
$id = $parts[1] ?? null;

// Debug: Uncomment to see what's happening
// echo json_encode(['debug_uri' => $requestUri, 'resource' => $resource, 'id' => $id]); exit;

// Routing Logic
try {
    switch ($resource) {
        case 'auth':
            require_once __DIR__ . '/../../../app/Http/Controllers/Api/AuthController.php';
            $controller = new AuthController();
            if ($id === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
                // Clear buffer before executing controller logic
                if (ob_get_length()) ob_clean(); 
                $controller->login();
            } else {
                throw new Exception('Endpoint not found', 404);
            }
            break;

        case 'attendance':
            require_once __DIR__ . '/../../../app/Http/Controllers/Api/AttendanceController.php';
            $controller = new AttendanceController();
            
            // Middleware: Verify Token
            // $controller->middleware('auth');

            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $controller->index();
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->store();
            } else {
                throw new Exception('Method not allowed', 405);
            }
            break;

        default:
             // If resource is empty, it might be the root /api/v1/ request
             if (empty($resource)) {
                 echo json_encode(['status' => 'success', 'message' => 'SAMS API v1 Running']);
                 exit;
             }
            throw new Exception("Resource '$resource' not found", 404);
    }
} catch (Exception $e) {
    ob_end_clean(); // Discard any garbage output
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
