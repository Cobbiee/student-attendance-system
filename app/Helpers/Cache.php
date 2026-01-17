<?php
/**
 * Cache Helper
 * Provides file-based caching for system-wide performance
 * Stores cached data in storage/cache directory
 */

class Cache
{
    /**
     * Default TTL (Time To Live) in seconds
     * Set to 5 minutes for dashboard statistics
     */
    private static $defaultTTL = 300; // 5 minutes

    /**
     * Cache directory path
     */
    private static $cacheDir = __DIR__ . '/../../storage/cache/';

    /**
     * Initialize cache storage
     * Ensures cache directory exists
     */
    private static function init()
    {
        if (!is_dir(self::$cacheDir)) {
            mkdir(self::$cacheDir, 0755, true);
        }
    }

    /**
     * Get cache file path for a key
     */
    private static function getFilePath($key)
    {
        // Use md5 to generate safe filenames from any key string
        return self::$cacheDir . md5($key) . '.cache';
    }

    /**
     * Get cached value by key
     * 
     * @param string $key Cache key
     * @return mixed|null Returns cached value or null if expired/not found
     */
    public static function get($key)
    {
        self::init();
        $file = self::getFilePath($key);

        if (!file_exists($file)) {
            return null;
        }

        $content = @file_get_contents($file);
        if ($content === false) {
            return null;
        }

        $data = @unserialize($content);
        if ($data === false || !isset($data['expires_at'])) {
            @unlink($file);
            return null;
        }

        // Check if cache has expired
        if (time() > $data['expires_at']) {
            @unlink($file);
            return null;
        }

        return $data['value'] ?? null;
    }

    /**
     * Store value in cache with TTL
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int|null $ttl Time to live in seconds (null = use default)
     * @return void
     */
    public static function set($key, $value, $ttl = null)
    {
        self::init();

        $ttl = $ttl ?? self::$defaultTTL;
        $data = [
            'value' => $value,
            'expires_at' => time() + $ttl,
            'created_at' => time()
        ];

        file_put_contents(self::getFilePath($key), serialize($data));
    }

    /**
     * Delete cached value by key
     * 
     * @param string $key Cache key
     * @return void
     */
    public static function delete($key)
    {
        self::init();
        $file = self::getFilePath($key);
        
        if (file_exists($file)) {
            @unlink($file);
        }
    }

    /**
     * Delete all cached values matching a pattern
     * NOTE: Since we hash keys, we cannot truly match patterns on keys.
     * This method clears ALL cache files as a safe fallback, or could be deprecated.
     * For now, we will clear all to be safe if a pattern is provided.
     * 
     * @param string $pattern Pattern to match (ignored in file-based impl)
     * @return int Number of keys deleted
     */
    public static function deletePattern($pattern)
    {
        self::init();
        
        // In file-based cache with hashed keys, we can't match patterns on original keys.
        // We'll clear everything to ensure consistency.
        $files = glob(self::$cacheDir . '*.cache');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (@unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Clear all cached values
     * 
     * @return void
     */
    public static function clear()
    {
        self::init();
        $files = glob(self::$cacheDir . '*.cache');
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    /**
     * Remember a value: Get from cache or execute callback and store
     * This is the most convenient method for caching
     * 
     * @param string $key Cache key
     * @param callable $callback Function to execute if cache miss
     * @param int|null $ttl Time to live in seconds
     * @return mixed Cached or freshly computed value
     */
    public static function remember($key, callable $callback, $ttl = null)
    {
        $cached = self::get($key);

        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();
        self::set($key, $value, $ttl);

        return $value;
    }

    /**
     * Check if a key exists and is not expired
     * 
     * @param string $key Cache key
     * @return bool
     */
    public static function has($key)
    {
        return self::get($key) !== null;
    }

    /**
     * Get cache statistics for debugging
     * 
     * @return array Statistics about cache usage
     */
    public static function stats()
    {
        self::init();
        $files = glob(self::$cacheDir . '*.cache');
        
        $total = count($files);
        $expired = 0;
        $active = 0;

        foreach ($files as $file) {
            $content = @file_get_contents($file);
            $data = @unserialize($content);
            
            if ($data && isset($data['expires_at']) && time() > $data['expires_at']) {
                $expired++;
            } else {
                $active++;
            }
        }

        return [
            'total_keys' => $total,
            'active_keys' => $active,
            'expired_keys' => $expired,
            'storage_path' => self::$cacheDir
        ];
    }
}
