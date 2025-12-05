<?php
// Автозагрузка классов
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Загрузка конфигураций
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/cache.php';

// Инициализация репозитория
$repository = new NewsRepository();

// Создание роутера
$router = new Router();

// Функция для создания slug
function createSlug($text) {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-zа-яё0-9]+/u', '-', $text);
    $text = trim($text, '-');
    return $text;
}

// Функция для преобразования slug в название
function slugToName($slug) {
    // Декодируем URL-encoded строку
    $slug = urldecode($slug);
    
    // Пробуем найти по точному соответствию slug в базе
    try {
        $repository = new NewsRepository();
        //ToDo  - пока видно только 1 слуг, 1 категория, возможно избыточо кешировать категории, с увеличением - стоит продумать...
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT name FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $result['name'];
        }
    } catch (Exception $e) {
        //ToDo реализовать обработку ошибок
    }
    
    // Если не нашли в БД, преобразуем slug обратно в читаемое название
    $name = str_replace('-', ' ', $slug);
    $name = mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
    return $name;
}

// Главная страница
$router->add('GET', '/', function() use ($repository) {
    $title = 'Новостной агрегатор - Главная';
    
    ob_start();
    include __DIR__ . '/templates/header.php';
    include __DIR__ . '/templates/news_list.php';
    include __DIR__ . '/templates/footer.php';
    echo ob_get_clean();
});

// Страница категории
$router->add('GET', '/category/{category}', function($category) use ($repository) {
    // Декодируем категорию из URL
    $categorySlug = urldecode($category);
    
    // Получаем название категории
    $categoryName = slugToName($categorySlug);
    $title = 'Новости категории: ' . htmlspecialchars($categoryName);
    
    ob_start();
    include __DIR__ . '/templates/header.php';
    include __DIR__ . '/templates/news_list.php';
    include __DIR__ . '/templates/footer.php';
    echo ob_get_clean();
});

// Страница категорий
$router->add('GET', '/categories', function() use ($repository) {
    $title = 'Все категории';
    $categories = $repository->getCategories();
    
    ob_start();
    include __DIR__ . '/templates/header.php';
    ?>
    <div class="row">
        <div class="col-lg-9">
            <h2 class="mb-4"><i class="bi bi-tags"></i> Все категории</h2>
            
            <?php if (empty($categories)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Категории не найдены
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($categories as $category): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <a href="/category/<?php echo htmlspecialchars(urlencode($category['slug'])); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </a>
                                </h5>
                                <p class="card-text">
                                    <span class="badge bg-primary">
                                        <?php echo $category['news_count']; ?> новостей
                                    </span>
                                </p>
                                <a href="/category/<?php echo htmlspecialchars(urlencode($category['slug'])); ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    Смотреть новости
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Сайдбар -->
        <div class="col-lg-3">
            <!-- Статистика -->
            <div class="sidebar-widget">
                <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Статистика</h5>
                <?php $totalNews = $repository->getNewsCount(); ?>
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Всего категорий:</span>
                        <strong><?php echo count($categories); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Всего новостей:</span>
                        <strong><?php echo number_format($totalNews); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/templates/footer.php';
    echo ob_get_clean();
});

// Поиск новостей
$router->add('GET', '/search', function() use ($repository) {
    $query = $_GET['q'] ?? '';
    $page = $_GET['page'] ?? 1;
    $perPage = 20;
    
    if (empty($query)) {
        header('Location: /');
        exit;
    }
    
    $title = 'Результаты поиска: ' . htmlspecialchars($query);
    $result = $repository->searchNews($query, $page, $perPage);
    
    ob_start();
    include __DIR__ . '/templates/header.php';
    ?>
    <div class="row">
        <div class="col-lg-12">
            <h2 class="mb-4">
                <i class="bi bi-search"></i> Результаты поиска
                <small class="text-muted"><?php echo htmlspecialchars($query); ?></small>
            </h2>
            
            <?php if (empty($result['news'])): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> 
                    По запросу "<?php echo htmlspecialchars($query); ?>" ничего не найдено
                </div>
                
                <div class="text-center mt-4">
                    <a href="/" class="btn btn-primary">
                        <i class="bi bi-house"></i> Вернуться на главную
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i> 
                    Найдено <?php echo $result['total']; ?> новостей
                </div>
                
                <div class="row">
                    <?php foreach ($result['news'] as $item): ?>
                    <div class="col-md-6 mb-4">
                        <div class="news-card card h-100">
                            <div class="card-body">
                                <?php if ($item['category_name']): ?>
                                <a href="/category/<?php echo htmlspecialchars(urlencode($item['category_slug'])); ?>" 
                                   class="category-badge d-inline-block mb-2">
                                    <?php echo htmlspecialchars($item['category_name']); ?>
                                </a>
                                <?php endif; ?>
                                
                                <h3 class="news-title h5">
                                    <a href="<?php echo htmlspecialchars($item['link']); ?>" 
                                       target="_blank" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($item['title']); ?>
                                    </a>
                                </h3>
                                
                                <p class="card-text text-muted mb-3">
                                    <?php 
                                    $description = $item['description'] ?? '';
                                    // Подсветка искомого слова в описании
                                    if (!empty($query)) {
                                        $description = preg_replace(
                                            '/(' . preg_quote($query, '/') . ')/i',
                                            '<mark>$1</mark>',
                                            $description
                                        );
                                    }
                                    echo nl2br(htmlspecialchars_decode($description));
                                    ?>
                                </p>
                                
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <div>
                                        <span class="news-date">
                                            <?php echo date('d.m.Y H:i', strtotime($item['pub_date'])); ?>
                                        </span>
                                        <span class="news-source ms-2"><?php echo $item['source']; ?></span>
                                    </div>
                                    <a href="<?php echo htmlspecialchars($item['link']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                        Читать <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Пагинация -->
                <?php if ($result['total_pages'] > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="bi bi-chevron-left"></i> Назад
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($result['total_pages'], $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $result['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Вперед <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
    include __DIR__ . '/templates/footer.php';
    echo ob_get_clean();
});

// Страница "О проекте"
$router->add('GET', '/about', function() {
    $title = 'О проекте';
    
    ob_start();
    include __DIR__ . '/templates/header.php';
    ?>
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h2 class="mb-4"><i class="bi bi-info-circle"></i> О проекте</h2>
            
            <div class="card mb-4">
                <div class="card-body">
                    <h3 class="card-title">Новостной агрегатор</h3>
                    <p class="card-text">
                        Это система автоматического сбора, хранения и отображения новостей 
                        из различных RSS-источников. Проект разработан на чистом PHP 8 
                        с использованием современных технологий для обеспечения 
                        высокой производительности и масштабируемости.
                    </p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-gear"></i> Технологии</h5>
                            <ul>
                                <li><strong>PHP 8</strong> - современная версия PHP</li>
                                <li><strong>MySQL 8</strong> - реляционная база данных</li>
                                <li><strong>Memcached</strong> - система кэширования</li>
                                <li><strong>Docker</strong> - контейнеризация</li>
                                <li><strong>Bootstrap 5</strong> - интерфейс пользователя</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-lightning"></i> Возможности</h5>
                            <ul>
                                <li>Автоматический сбор новостей</li>
                                <li>Фильтрация по категориям и дате</li>
                                <li>Полнотекстовый поиск</li>
                                <li>Кэширование для высокой производительности</li>
                                <li>Адаптивный дизайн</li>
                                <li>Архивация старых новостей</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-github"></i> Исходный код</h5>
                    <p class="card-text">
                        Проект доступен на GitHub. Вы можете использовать его как основу 
                        для создания собственных новостных агрегаторов или изучать код 
                        для понимания принципов работы современных веб-приложений.
                    </p>
                    <a href="https://github.com/VoronovIgor/news_aggregator" class="btn btn-primary" target="_blank">
                        <i class="bi bi-box-arrow-up-right"></i> Проект на GitHub
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/templates/footer.php';
    echo ob_get_clean();
});


// Запуск роутера
$router->run();