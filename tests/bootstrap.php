<?php
require_once __DIR__ . '/../vendor/autoload.php';

// Mock session for testing
if (session_status() === PHP_SESSION_NONE) {
    // session_start(); // Don't actually start session in CLI, just mock $_SESSION
    $_SESSION = [];
}

// Define constants
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}
