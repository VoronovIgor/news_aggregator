<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Cache.php';
require_once __DIR__ . '/../classes/NewsParser.php';
require_once __DIR__ . '/../classes/NewsRepository.php';

// Логирование
error_log("[" . date('Y-m-d H:i:s') . "] Starting news update");

try {
    // Инициализация
    $parser = new NewsParser();
    $repository = new NewsRepository();
    
    // Получаем новости
    $newsItems = $parser->fetchNews();
    
    if (empty($newsItems)) {
        error_log("No news items fetched");
        exit(0);
    }
    
    // Сохраняем новости
    $saved = $repository->saveNews($newsItems);
    
    error_log("News update completed: {$saved} new items saved");
    
    // Архивируем старые новости (старше 30 дней)
    $oldNews = $repository->getOldNews(30);
    if (!empty($oldNews)) {
        $oldIds = array_column($oldNews, 'id');
        $archived = $repository->archiveNews($oldIds);
        error_log("Archived {$archived} old news items");
    }
    
} catch (Exception $e) {
    error_log("Error in news update: " . $e->getMessage());
    exit(1);
}

exit(0);