<?php
/**
 * Database Connection Manager
 * Singleton pattern for PDO database connection
 */

class Database {
    private static $instance = null;
    private $connection;
    private $driver;
    
    private function __construct() {
        $config = require __DIR__ . '/../../config/database.php';
        $this->driver = $config['driver'];
        
        try {
            // Build DSN based on driver type
            if ($config['driver'] === 'pgsql') {
                // PostgreSQL connection (Neon)
                $dsn = "pgsql:host={$config['host']};port={$config['port']};dbname={$config['database']};sslmode={$config['sslmode']}";
            } else {
                // MySQL connection (fallback)
                $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}";
            }
            
            $this->connection = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        } catch (PDOException $e) {
            // Throw exception instead of die() to allow API to handle it gracefully
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database query error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    public function execute($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    /**
     * Check if database driver is PostgreSQL
     * @return bool
     */
    public function isPgsql() {
        return $this->driver === 'pgsql';
    }
    
    /**
     * Check if database driver is MySQL
     * @return bool
     */
    public function isMysql() {
        return $this->driver === 'mysql';
    }
    
    /**
     * Get database driver name
     * @return string
     */
    public function getDriver() {
        return $this->driver;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
