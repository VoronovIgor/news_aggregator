<?php
class Router {
    private $routes = [];
    
    public function add($method, $path, $callback) {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'callback' => $callback
        ];
    }
    
    public function run() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $requestPath = rtrim($requestPath, '/') ?: '/';
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }
            
            $pattern = $this->buildPattern($route['path']);
            
            if (preg_match($pattern, $requestPath, $matches)) {
                // Убираем полное совпадение
                array_shift($matches);
                
                // Преобразуем числовые ключи в значения
                $matches = array_values($matches);
                
                try {
                    // Используем call_user_func_array для совместимости
                    return call_user_func_array($route['callback'], $matches);
                } catch (Exception $e) {
                    $this->error(500, $e->getMessage());
                    return;
                }
            }
        }
        
        $this->error(404, 'Page not found');
    }
    
    private function buildPattern($path) {
        // Заменяем {param} на named capture groups
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
    
    private function error($code, $message) {
        http_response_code($code);
        
        $errorTitles = [
            404 => 'Page Not Found',
            500 => 'Internal Server Error'
        ];
        
        $title = $errorTitles[$code] ?? 'Error';
        
        // Рендерим шаблон ошибки
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo htmlspecialchars($title); ?> - Новостной агрегатор</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body>
            <div class="container mt-5">
                <div class="alert alert-danger">
                    <h2 class="alert-heading"><?php echo htmlspecialchars($title); ?></h2>
                    <p><?php echo htmlspecialchars($message); ?></p>
                    <hr>
                    <a href="/" class="btn btn-primary">Вернуться на главную</a>
                </div>
            </div>
        </body>
        </html>
        <?php
        echo ob_get_clean();
    }
}