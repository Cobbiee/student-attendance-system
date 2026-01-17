<?php
/**
 * Rate Limiter Helper
 * Implements Token Bucket algorithm for API rate limiting
 * Uses file-based caching for persistence
 */

class RateLimiter {
    
    private static $storageDir = __DIR__ . '/../../storage/cache/rate_limits';
    
    /**
     * Initialize storage directory
     */
    private static function init() {
        if (!is_dir(self::$storageDir)) {
            mkdir(self::$storageDir, 0755, true);
        }
    }
    
    /**
     * Check if request is allowed
     * 
     * @param string $key Identifier (e.g., 'api:get-record:' . $ip)
     * @param int $maxRequests Maximum requests allowed
     * @param int $windowSeconds Time window in seconds
     * @return bool True if allowed, False if limit exceeded
     */
    public static function check($key, $maxRequests = 60, $windowSeconds = 60) {
        self::init();
        
        $filename = self::$storageDir . '/' . md5($key) . '.json';
        $current = time();
        
        // Read existing data
        $data = ['count' => 0, 'start_time' => $current];
        if (file_exists($filename)) {
            $content = file_get_contents($filename);
            if ($content) {
                $decoded = json_decode($content, true);
                if ($decoded) {
                    $data = $decoded;
                }
            }
        }
        
        // Reset window if expired
        if ($current - $data['start_time'] > $windowSeconds) {
            $data = ['count' => 0, 'start_time' => $current];
        }
        
        // Increment count
        $data['count']++;
        
        // Save updated data
        file_put_contents($filename, json_encode($data));
        
        // Check limit
        return $data['count'] <= $maxRequests;
    }
    
    /**
     * Get headers for rate limiting
     */
    public static function getHeaders($key, $maxRequests = 60, $windowSeconds = 60) {
        self::init();
        $filename = self::$storageDir . '/' . md5($key) . '.json';
        
        $data = ['count' => 0, 'start_time' => time()];
        if (file_exists($filename)) {
            $decoded = json_decode(file_get_contents($filename), true);
            if ($decoded) $data = $decoded;
        }
        
        $remaining = max(0, $maxRequests - $data['count']);
        $reset = $data['start_time'] + $windowSeconds;
        
        return [
            'X-RateLimit-Limit' => $maxRequests,
            'X-RateLimit-Remaining' => $remaining,
            'X-RateLimit-Reset' => $reset
        ];
    }
    
    /**
     * Middleware-style check
     * Exits script if limit exceeded
     */
    public static function throttle($maxRequests = 60, $windowSeconds = 60) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $uri = $_SERVER['REQUEST_URI'] ?? 'unknown';
        $key = "api:{$uri}:{$ip}";
        
        if (!self::check($key, $maxRequests, $windowSeconds)) {
            $headers = self::getHeaders($key, $maxRequests, $windowSeconds);
            foreach ($headers as $name => $value) {
                header("{$name}: {$value}");
            }
            
            http_response_code(429);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Too Many Requests',
                'message' => 'You have exceeded the rate limit. Please try again later.'
            ]);
            exit;
        }
        
        // Set headers for allowed requests too
        $headers = self::getHeaders($key, $maxRequests, $windowSeconds);
        foreach ($headers as $name => $value) {
            header("{$name}: {$value}");
        }
    }
}
