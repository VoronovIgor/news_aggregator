<?php
class NewsRepository {
    private $db;
    private $cache;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->cache = Cache::getInstance();
    }
    
    public function saveNews($newsItems) {
        if (empty($newsItems)) {
            return 0;
        }
        
        $saved = 0;
        
        try {
            $this->db->beginTransaction();
            
            foreach ($newsItems as $news) {
                // Проверяем, существует ли уже новость
                $stmt = $this->db->prepare("SELECT id FROM news WHERE link = ? OR guid = ?");
                $stmt->execute([$news['link'], $news['guid']]);
                
                if ($stmt->fetch()) {
                    continue; // Новость уже существует
                }
                
                // Получаем ID категории
                $categoryId = $this->getOrCreateCategory($news['category']);
                
                // Сохраняем новость
                $stmt = $this->db->prepare("
                    INSERT INTO news 
                    (title, description, link, pub_date, category_id, source, guid, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                
                $stmt->execute([
                    $news['title'],
                    $news['description'],
                    $news['link'],
                    $news['pub_date'],
                    $categoryId,
                    $news['source'],
                    $news['guid']
                ]);
                
                $saved++;
                
                // Инвалидируем кэш при добавлении новых новостей
                $this->cache->deleteByPattern('news_list_');
                $this->cache->delete('latest_news');
                $this->cache->delete('news_count');
            }
            
            $this->db->commit();
            
            return $saved;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error saving news: " . $e->getMessage());
            return 0;
        }
    }
    
    private function getOrCreateCategory($categoryName) {
        $slug = $this->createSlug($categoryName);
        
        // Сначала пытаемся найти существующую категорию
        $stmt = $this->db->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $result['id'];
        }
        
        // Создаем новую категорию
        $stmt = $this->db->prepare("
            INSERT INTO categories (name, slug, created_at, updated_at) 
            VALUES (?, ?, NOW(), NOW())
        ");
        $stmt->execute([$categoryName, $slug]);
        
        // Инвалидируем кэш категорий
        $this->cache->delete('all_categories');
        $this->cache->deleteByPattern('news_by_category_');
        
        return $this->db->lastInsertId();
    }
    
    private function createSlug($text) {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^a-zа-яё0-9]+/u', '-', $text);
        $text = trim($text, '-');
        return $text;
    }
    
    public function getNews($page = 1, $perPage = 20, $category = null, $date = null) {
        $cacheKey = "news_list_" . md5($page . $perPage . $category . $date);
        
        // Пытаемся получить из кэша
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $offset = ($page - 1) * $perPage;
        $params = [];
        $where = ["n.is_active = 1"];
        
        if ($category) {
            // Используем slug для поиска категории
            $where[] = "c.slug = ?";
            $params[] = $category;
        }
        
        if ($date) {
            $where[] = "DATE(n.pub_date) = ?";
            $params[] = $date;
        }
        
        $whereClause = empty($where) ? "" : "WHERE " . implode(" AND ", $where);
        
        $sql = "
            SELECT n.*, c.name as category_name, c.slug as category_slug 
            FROM news n 
            LEFT JOIN categories c ON n.category_id = c.id 
            {$whereClause}
            ORDER BY n.pub_date DESC 
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $news = $stmt->fetchAll();
        
        // Получаем общее количество для пагинации
        $countSql = "
            SELECT COUNT(*) as total 
            FROM news n 
            LEFT JOIN categories c ON n.category_id = c.id 
            {$whereClause}
        ";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(array_slice($params, 0, count($params) - 2));
        $total = $countStmt->fetch()['total'];
        
        $result = [
            'news' => $news,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
        
        // Сохраняем в кэш на 5 минут
        $this->cache->set($cacheKey, $result, 300);
        
        return $result;
    }
    
    public function getLatestNews($limit = 10) {
        $cacheKey = "latest_news_{$limit}";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $stmt = $this->db->prepare("
            SELECT n.*, c.name as category_name, c.slug as category_slug 
            FROM news n 
            LEFT JOIN categories c ON n.category_id = c.id 
            WHERE n.is_active = 1 
            ORDER BY n.pub_date DESC 
            LIMIT ?
        ");
        
        $stmt->execute([$limit]);
        $news = $stmt->fetchAll();
        
        $this->cache->set($cacheKey, $news, 300);
        
        return $news;
    }
    
    public function getNewsByCategory($limit = 5) {
        $cacheKey = "news_by_category_{$limit}";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $stmt = $this->db->prepare("
            SELECT c.name as category_name, c.slug as category_slug, 
                   COUNT(n.id) as news_count,
                   MAX(n.pub_date) as latest_date
            FROM categories c 
            LEFT JOIN news n ON c.id = n.category_id AND n.is_active = 1
            GROUP BY c.id, c.name, c.slug 
            ORDER BY news_count DESC, c.name ASC
            LIMIT ?
        ");
        
        $stmt->execute([$limit]);
        $categories = $stmt->fetchAll();
        
        $this->cache->set($cacheKey, $categories, 600);
        
        return $categories;
    }
    
    public function getCategories() {
        $cacheKey = "all_categories";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $stmt = $this->db->prepare("
            SELECT c.*, COUNT(n.id) as news_count 
            FROM categories c 
            LEFT JOIN news n ON c.id = n.category_id AND n.is_active = 1 
            GROUP BY c.id 
            ORDER BY c.name ASC
        ");
        
        $stmt->execute();
        $categories = $stmt->fetchAll();
        
        $this->cache->set($cacheKey, $categories, 3600);
        
        return $categories;
    }
    
    public function searchNews($query, $page = 1, $perPage = 20) {
        $cacheKey = "search_" . md5($query . $page . $perPage);
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT n.*, c.name as category_name, c.slug as category_slug,
                   MATCH(n.title, n.description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
            FROM news n 
            LEFT JOIN categories c ON n.category_id = c.id 
            WHERE n.is_active = 1 
            AND MATCH(n.title, n.description) AGAINST(? IN NATURAL LANGUAGE MODE)
            ORDER BY relevance DESC, n.pub_date DESC 
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$query, $query, $perPage, $offset]);
        $news = $stmt->fetchAll();
        
        $countSql = "
            SELECT COUNT(*) as total 
            FROM news n 
            WHERE n.is_active = 1 
            AND MATCH(n.title, n.description) AGAINST(? IN NATURAL LANGUAGE MODE)
        ";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute([$query]);
        $total = $countStmt->fetch()['total'];
        
        $result = [
            'news' => $news,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage),
            'query' => $query
        ];
        
        $this->cache->set($cacheKey, $result, 300);
        
        return $result;
    }
    
    public function getNewsCount() {
        $cacheKey = "news_count";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM news WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->fetch()['count'];
        
        $this->cache->set($cacheKey, $result, 300);
        
        return $result;
    }
    
    public function getOldNews($days = 30) {
        $stmt = $this->db->prepare("
            SELECT id, link 
            FROM news 
            WHERE pub_date < DATE_SUB(NOW(), INTERVAL ? DAY) 
            AND is_active = 1
            LIMIT 1000
        ");
        
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }
    
    public function archiveNews($newsIds) {
        if (empty($newsIds)) {
            return 0;
        }
        
        $placeholders = str_repeat('?,', count($newsIds) - 1) . '?';
        
        $stmt = $this->db->prepare("
            UPDATE news 
            SET is_active = 0, updated_at = NOW() 
            WHERE id IN ($placeholders)
        ");
        
        $stmt->execute($newsIds);
        $affected = $stmt->rowCount();
        
        // Инвалидируем кэш
        $this->cache->deleteByPattern('news_list_');
        $this->cache->delete('latest_news');
        $this->cache->delete('news_count');
        
        return $affected;
    }
    
    public function getCategoryIdBySlug($slug) {
        $stmt = $this->db->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        $result = $stmt->fetch();
        
        return $result ? $result['id'] : null;
    }
    
    public function getCategoryNameBySlug($slug) {
        $stmt = $this->db->prepare("SELECT name FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        $result = $stmt->fetch();
        
        return $result ? $result['name'] : null;
    }
    
    public function getNewsCountByCategory($categorySlug) {
        $categoryId = $this->getCategoryIdBySlug($categorySlug);
        if (!$categoryId) {
            return 0;
        }
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM news WHERE category_id = ? AND is_active = 1");
        $stmt->execute([$categoryId]);
        $result = $stmt->fetch();
        
        return $result['count'];
    }
    
    public function getRecentDates($limit = 7) {
        $cacheKey = "recent_dates_{$limit}";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }
        
        $stmt = $this->db->prepare("
            SELECT DISTINCT DATE(pub_date) as news_date 
            FROM news 
            WHERE is_active = 1 
            ORDER BY pub_date DESC 
            LIMIT ?
        ");
        
        $stmt->execute([$limit]);
        $dates = $stmt->fetchAll();
        
        $this->cache->set($cacheKey, $dates, 3600);
        
        return $dates;
    }
    
    public function cleanupDatabase($days = 90) {
        try {
            // Архивируем старые новости
            $oldNews = $this->getOldNews($days);
            if (!empty($oldNews)) {
                $oldIds = array_column($oldNews, 'id');
                $archived = $this->archiveNews($oldIds);
                error_log("Archived {$archived} old news items");
            }
            
            // Удаляем неактивные новости старше 180 дней
            $stmt = $this->db->prepare("
                DELETE FROM news 
                WHERE is_active = 0 
                AND updated_at < DATE_SUB(NOW(), INTERVAL ? DAY)
                LIMIT 1000
            ");
            $stmt->execute([180]);
            $deleted = $stmt->rowCount();
            
            if ($deleted > 0) {
                error_log("Deleted {$deleted} inactive news items");
            }
            
            return ['archived' => $archived ?? 0, 'deleted' => $deleted];
            
        } catch (Exception $e) {
            error_log("Error cleaning up database: " . $e->getMessage());
            return ['archived' => 0, 'deleted' => 0];
        }
    }
}