<?php
// Конфигурация кэширования
define('MEMCACHED_HOST', getenv('MEMCACHED_HOST') ?: 'memcached');
define('MEMCACHED_PORT', 11211);
define('CACHE_PREFIX', 'news_aggregator_');
define('CACHE_TTL', 3600); // 1 час