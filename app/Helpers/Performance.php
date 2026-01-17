<?php
/**
 * Performance Helper
 * Provides performance monitoring, query optimization, and lazy loading utilities
 */

class Performance
{
    private static $queryLog = [];
    private static $startTime = null;
    private static $enabled = true;
    
    /**
     * Start performance monitoring
     */
    public static function start()
    {
        self::$startTime = microtime(true);
        self::$queryLog = [];
    }
    
    /**
     * Log a database query for performance tracking
     */
    public static function logQuery($sql, $params = [], $duration = null)
    {
        if (!self::$enabled) return;
        
        self::$queryLog[] = [
            'sql' => $sql,
            'params' => $params,
            'duration' => $duration,
            'time' => microtime(true)
        ];
    }
    
    /**
     * Get query statistics
     */
    public static function getQueryStats()
    {
        $totalQueries = count(self::$queryLog);
        $totalTime = array_sum(array_column(self::$queryLog, 'duration'));
        $slowQueries = array_filter(self::$queryLog, fn($q) => ($q['duration'] ?? 0) > 0.1);
        
        return [
            'total_queries' => $totalQueries,
            'total_time' => round($totalTime * 1000, 2) . 'ms',
            'slow_queries' => count($slowQueries),
            'avg_query_time' => $totalQueries > 0 
                ? round(($totalTime / $totalQueries) * 1000, 2) . 'ms' 
                : '0ms'
        ];
    }
    
    /**
     * Get page load time
     */
    public static function getLoadTime()
    {
        if (self::$startTime === null) return 0;
        return round((microtime(true) - self::$startTime) * 1000, 2);
    }
    
    /**
     * Get memory usage
     */
    public static function getMemoryUsage()
    {
        return [
            'current' => self::formatBytes(memory_get_usage()),
            'peak' => self::formatBytes(memory_get_peak_usage())
        ];
    }
    
    /**
     * Format bytes to human readable format
     */
    private static function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
    
    /**
     * Get performance summary as HTML (for debug mode)
     */
    public static function getSummaryHtml()
    {
        $stats = self::getQueryStats();
        $memory = self::getMemoryUsage();
        $loadTime = self::getLoadTime();
        
        return <<<HTML
<div style="position: fixed; bottom: 10px; right: 10px; background: #1a1a2e; color: #eee; padding: 10px 15px; border-radius: 8px; font-size: 11px; font-family: monospace; z-index: 9999; box-shadow: 0 2px 10px rgba(0,0,0,0.3);">
    <strong>Performance</strong><br>
    Load: {$loadTime}ms | Queries: {$stats['total_queries']} ({$stats['total_time']}) | Memory: {$memory['current']}
</div>
HTML;
    }
    
    /**
     * Optimize pagination query - add proper limits
     */
    public static function optimizePagination($page, $perPage, $maxPage = 1000)
    {
        $page = max(1, min((int)$page, $maxPage));
        $perPage = min(max(10, (int)$perPage), 100);
        $offset = ($page - 1) * $perPage;
        
        return [
            'page' => $page,
            'per_page' => $perPage,
            'offset' => $offset,
            'limit' => $perPage
        ];
    }
    
    /**
     * Create optimized count query
     */
    public static function createCountQuery($baseQuery)
    {
        // Remove ORDER BY and LIMIT for count queries
        $countQuery = preg_replace('/ORDER BY .+$/i', '', $baseQuery);
        $countQuery = preg_replace('/LIMIT \d+/i', '', $countQuery);
        $countQuery = preg_replace('/OFFSET \d+/i', '', $countQuery);
        
        // Wrap in count
        return "SELECT COUNT(*) as total FROM ({$countQuery}) as count_query";
    }
    
    /**
     * Lazy load data - returns a closure that executes on first access
     */
    public static function lazyLoad(callable $loader)
    {
        return new class($loader) {
            private $loader;
            private $loaded = false;
            private $value = null;
            
            public function __construct($loader) {
                $this->loader = $loader;
            }
            
            public function get() {
                if (!$this->loaded) {
                    $this->value = ($this->loader)();
                    $this->loaded = true;
                }
                return $this->value;
            }
            
            public function isLoaded() {
                return $this->loaded;
            }
        };
    }
    
    /**
     * Batch database operations for better performance
     */
    public static function batchInsert($db, $table, $columns, $rows, $batchSize = 100)
    {
        if (empty($rows)) return 0;
        
        $totalInserted = 0;
        $batches = array_chunk($rows, $batchSize);
        
        foreach ($batches as $batch) {
            $placeholders = [];
            $values = [];
            
            foreach ($batch as $row) {
                $rowPlaceholders = array_fill(0, count($columns), '?');
                $placeholders[] = '(' . implode(', ', $rowPlaceholders) . ')';
                $values = array_merge($values, array_values($row));
            }
            
            $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES " . implode(', ', $placeholders);
            $totalInserted += $db->execute($sql, $values);
        }
        
        return $totalInserted;
    }
    
    /**
     * Batch UPSERT (Insert or Update) for PostgreSQL
     */
    public static function batchUpsert($db, $table, $columns, $rows, $conflictColumns, $updateColumns, $batchSize = 100)
    {
        if (empty($rows)) return 0;
        
        $totalUpserted = 0;
        $batches = array_chunk($rows, $batchSize);
        
        foreach ($batches as $batch) {
            $placeholders = [];
            $values = [];
            
            foreach ($batch as $row) {
                $rowPlaceholders = array_fill(0, count($columns), '?');
                $placeholders[] = '(' . implode(', ', $rowPlaceholders) . ')';
                $values = array_merge($values, array_values($row));
            }
            
            $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES " . implode(', ', $placeholders);
            
            // Add ON CONFLICT clause
            $conflictStr = implode(', ', $conflictColumns);
            $updateParts = [];
            foreach ($updateColumns as $col) {
                $updateParts[] = "{$col} = EXCLUDED.{$col}";
            }
            $updateStr = implode(', ', $updateParts);
            
            $sql .= " ON CONFLICT ({$conflictStr}) DO UPDATE SET {$updateStr}";
            
            $totalUpserted += $db->execute($sql, $values);
        }
        
        return $totalUpserted;
    }
    
    /**
     * Enable/disable performance monitoring
     */
    public static function setEnabled($enabled)
    {
        self::$enabled = (bool)$enabled;
    }
    
    /**
     * Get query log for debugging
     */
    public static function getQueryLog()
    {
        return self::$queryLog;
    }
}

/**
 * Lazy Loading Collection for database results
 */
class LazyCollection implements \Iterator, \Countable
{
    private $db;
    private $query;
    private $params;
    private $loaded = false;
    private $data = [];
    private $position = 0;
    
    public function __construct($db, $query, $params = [])
    {
        $this->db = $db;
        $this->query = $query;
        $this->params = $params;
    }
    
    private function load()
    {
        if (!$this->loaded) {
            $this->data = $this->db->fetchAll($this->query, $this->params);
            $this->loaded = true;
        }
    }
    
    public function current(): mixed
    {
        $this->load();
        return $this->data[$this->position];
    }
    
    public function key(): mixed
    {
        return $this->position;
    }
    
    public function next(): void
    {
        ++$this->position;
    }
    
    public function rewind(): void
    {
        $this->position = 0;
    }
    
    public function valid(): bool
    {
        $this->load();
        return isset($this->data[$this->position]);
    }
    
    public function count(): int
    {
        $this->load();
        return count($this->data);
    }
    
    public function toArray(): array
    {
        $this->load();
        return $this->data;
    }
    
    public function first()
    {
        $this->load();
        return $this->data[0] ?? null;
    }
    
    public function isEmpty(): bool
    {
        $this->load();
        return empty($this->data);
    }
}
