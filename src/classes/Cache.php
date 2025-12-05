<?php
class Cache {
    private static $instance = null;
    private $memcached;
    private $prefix;
    private $enabled = true;
    
    private function __construct() {
        require_once __DIR__ . '/../config/cache.php';
        
        $this->prefix = CACHE_PREFIX;
        
        try {
            $this->memcached = new Memcached();
            $this->memcached->addServer(MEMCACHED_HOST, MEMCACHED_PORT);
            
            // Проверка соединения
            $stats = $this->memcached->getStats();
            if (!$stats || !isset($stats[MEMCACHED_HOST . ':' . MEMCACHED_PORT])) {
                $this->enabled = false;
                error_log("Memcached connection failed, falling back to no cache");
            }
        } catch (Exception $e) {
            $this->enabled = false;
            error_log("Cache initialization failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function get($key) {
        if (!$this->enabled) {
            return false;
        }
        
        $fullKey = $this->prefix . $key;
        $value = $this->memcached->get($fullKey);
        
        if ($this->memcached->getResultCode() === Memcached::RES_SUCCESS) {
            return $value;
        }
        
        return false;
    }
    
    public function set($key, $value, $ttl = null) {
        if (!$this->enabled) {
            return false;
        }
        
        if ($ttl === null) {
            $ttl = CACHE_TTL;
        }
        
        $fullKey = $this->prefix . $key;
        return $this->memcached->set($fullKey, $value, $ttl);
    }
    
    public function delete($key) {
        if (!$this->enabled) {
            return false;
        }
        
        $fullKey = $this->prefix . $key;
        return $this->memcached->delete($fullKey);
    }
    
    public function deleteByPattern($pattern) {
        if (!$this->enabled) {
            return false;
        }
        
        $keys = $this->memcached->getAllKeys();
        if (!$keys) {
            return false;
        }
        
        $deleted = 0;
        foreach ($keys as $key) {
            if (strpos($key, $this->prefix . $pattern) === 0) {
                $this->memcached->delete($key);
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    public function clear() {
        if (!$this->enabled) {
            return false;
        }
        
        return $this->memcached->flush();
    }
    
    public function isEnabled() {
        return $this->enabled;
    }
    
    public function getStats() {
        if (!$this->enabled) {
            return false;
        }
        
        return $this->memcached->getStats();
    }
}