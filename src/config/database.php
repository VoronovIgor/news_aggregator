<?php
// Конфигурация базы данных
define('DB_HOST', getenv('DB_HOST') ?: 'mysql');
define('DB_NAME', getenv('DB_NAME') ?: 'news_aggregator');
define('DB_USER', getenv('DB_USER') ?: 'news_user');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: 'secure_password_123');
define('DB_CHARSET', 'utf8mb4');