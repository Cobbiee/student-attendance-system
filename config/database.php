<?php
/**
 * Database Configuration for Neon Cloud PostgreSQL
 * Cloud-based Neon database connection
 * Optimized for performance with persistent connections
 */

return [
    'driver' => 'pgsql',  // PostgreSQL driver
    'host' => getenv('DB_HOST') ?: 'ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech',
    'port' => getenv('DB_PORT') ?: '5432',
    'database' => getenv('DB_DATABASE') ?: 'neondb',
    'username' => getenv('DB_USERNAME') ?: 'neondb_owner',
    'password' => getenv('DB_PASSWORD') ?: 'npg_D5tynQbPr4pB',
    'charset' => 'utf8',
    'prefix' => '',
    'schema' => 'public',
    'sslmode' => 'require',  // SSL required for cloud connection
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => true,  // Enable persistent connections for better performance
        PDO::ATTR_TIMEOUT => 5,  // Connection timeout in seconds
    ]
];
