<?php
class NewsParser {
    private $rssUrl;
    
    public function __construct($rssUrl = 'https://ria.ru/export/rss2/archive/index.xml') {
        $this->rssUrl = $rssUrl;
    }
    
    public function fetchNews() {
        try {
            // Получаем RSS фид
            $content = @file_get_contents($this->rssUrl, false, stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'header' => "User-Agent: NewsAggregator/1.0\r\n"
                ]
            ]));
            
            if (!$content) {
                throw new Exception("Failed to fetch RSS feed from {$this->rssUrl}");
            }
            
            // Парсим XML
            $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NOCDATA);
            
            if (!$xml) {
                throw new Exception("Failed to parse XML");
            }
            
            $newsItems = [];
            
            foreach ($xml->channel->item as $item) {
                $newsItem = [
                    'title' => (string)$item->title,
                    'description' => $this->cleanDescription((string)$item->description),
                    'link' => (string)$item->link,
                    'pub_date' => date('Y-m-d H:i:s', strtotime((string)$item->pubDate)),
                    'guid' => (string)$item->guid,
                    'category' => $this->extractCategory($item),
                    'source' => 'ria.ru'
                ];
                
                // Извлекаем изображение, если есть
                if (isset($item->enclosure)) {
                    $newsItem['image'] = (string)$item->enclosure['url'];
                }
                
                // Парсим медиа контент
                $namespaces = $item->getNamespaces(true);
                if (isset($namespaces['media'])) {
                    $media = $item->children($namespaces['media']);
                    if (isset($media->content)) {
                        $newsItem['media_content'] = (string)$media->content['url'];
                    }
                }
                
                $newsItems[] = $newsItem;
            }
            
            return $newsItems;
            
        } catch (Exception $e) {
            error_log("NewsParser error: " . $e->getMessage());
            return [];
        }
    }
    
    private function cleanDescription($description) {
        // Удаляем HTML теги
        $description = strip_tags($description);
        
        // Очищаем от лишних пробелов
        $description = trim(preg_replace('/\s+/', ' ', $description));
        
        // Обрезаем слишком длинные описания
        if (mb_strlen($description) > 500) {
            $description = mb_substr($description, 0, 497) . '...';
        }
        
        return $description;
    }
    
    private function extractCategory($item) {
        // Используем категорию прямо из RSS фида
        if (isset($item->category)) {
            return (string)$item->category;
        }
        
        // Если категории нет в RSS, используем "Общее"
        return 'Общее';
    }
}