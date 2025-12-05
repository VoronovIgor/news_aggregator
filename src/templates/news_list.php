<?php
// Определяем параметры пагинации
$page = $_GET['page'] ?? 1;
$perPage = $_GET['per_page'] ?? 20;
$category = $_GET['category'] ?? null;
$date = $_GET['date'] ?? null;

// Если category пришел из URL параметра, декодируем его
if ($category) {
    $category = urldecode($category);
}

// Получаем новости
$repository = new NewsRepository();
$result = $repository->getNews($page, $perPage, $category, $date);
$news = $result['news'];

// Получаем популярные категории
$popularCategories = $repository->getNewsByCategory(10);

// Если категория указана, но новостей нет - показываем сообщение
if ($category && empty($news)) {
    ?>
    <div class="alert alert-info mt-4">
        <i class="bi bi-info-circle"></i> 
        Новости в категории "<?php echo htmlspecialchars($category); ?>" не найдены.
        <a href="/" class="alert-link">Вернуться на главную</a>
    </div>
    <?php
    return;
}
?>

<div class="row">
    <!-- Основной контент -->
    <div class="col-lg-9">
        <!-- Фильтры -->
        <div class="sidebar-widget mb-4">
            <h5 class="mb-3"><i class="bi bi-filter"></i> Фильтры</h5>
            <form method="GET" class="row g-2">
                <?php if ($category): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars(urlencode($category)); ?>">
                <?php endif; ?>
                
                <div class="col-md-4">
                    <label for="date" class="form-label">Дата:</label>
                    <input type="date" class="form-control" id="date" name="date" 
                           value="<?php echo htmlspecialchars($date ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label for="per_page" class="form-label">На странице:</label>
                    <select class="form-select" id="per_page" name="per_page">
                        <option value="10" <?php echo $perPage == 10 ? 'selected' : ''; ?>>10</option>
                        <option value="20" <?php echo $perPage == 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $perPage == 50 ? 'selected' : ''; ?>>50</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> Применить
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Заголовок раздела -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <?php if ($category): ?>
                    <i class="bi bi-tag"></i> <?php echo htmlspecialchars($category); ?>
                <?php else: ?>
                    <i class="bi bi-newspaper"></i> Все новости
                <?php endif; ?>
            </h2>
            <div class="text-muted">
                Всего: <?php echo number_format($result['total']); ?> новостей
            </div>
        </div>
        
        <!-- Список новостей -->
        <?php if (empty($news)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Новости не найдены
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($news as $item): ?>
                <div class="col-md-6">
                    <div class="news-card card h-100">
                        <div class="card-body">
                            <!-- Категория -->
                            <?php if ($item['category_name']): ?>
                            <a href="/category/<?php echo htmlspecialchars(urlencode($item['category_slug'])); ?>" 
                               class="category-badge d-inline-block mb-2">
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </a>
                            <?php endif; ?>
                            
                            <!-- Заголовок -->
                            <h3 class="news-title h5">
                                <a href="<?php echo htmlspecialchars($item['link']); ?>" 
                                   target="_blank" class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($item['title']); ?>
                                </a>
                            </h3>
                            
                            <!-- Описание -->
                            <p class="card-text text-muted mb-3">
                                <?php echo nl2br(htmlspecialchars($item['description'] ?? '')); ?>
                            </p>
                            
                            <!-- Мета-информация -->
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <div>
                                    <span class="news-date" data-date="<?php echo htmlspecialchars($item['pub_date']); ?>">
                                        <?php echo date('d.m.Y H:i', strtotime($item['pub_date'])); ?>
                                    </span>
                                    <span class="news-source ms-2"><?php echo htmlspecialchars($item['source']); ?></span>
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
    
    <!-- Сайдбар -->
    <div class="col-lg-3">
        <!-- Статистика -->
        <div class="sidebar-widget">
            <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Статистика</h5>
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Новостей:</span>
                    <strong><?php echo number_format($result['total']); ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Страниц:</span>
                    <strong><?php echo $result['total_pages']; ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Кэширование:</span>
                    <strong class="<?php echo Cache::getInstance()->isEnabled() ? 'text-success' : 'text-danger'; ?>">
                        <?php echo Cache::getInstance()->isEnabled() ? 'Вкл' : 'Выкл'; ?>
                    </strong>
                </div>
            </div>
        </div>
        
        <!-- Популярные категории -->
        <div class="sidebar-widget">
            <h5 class="mb-3"><i class="bi bi-fire"></i> Популярные категории</h5>
            <div class="list-group">
                <?php foreach ($popularCategories as $cat): ?>
                <a href="/category/<?php echo htmlspecialchars(urlencode($cat['category_slug'])); ?>" 
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                    <span class="badge bg-primary rounded-pill"><?php echo $cat['news_count']; ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Последние новости -->
        <div class="sidebar-widget">
            <h5 class="mb-3"><i class="bi bi-clock-history"></i> Последние новости</h5>
            <?php $latestNews = $repository->getLatestNews(5); ?>
            <div class="list-group">
                <?php foreach ($latestNews as $item): ?>
                <a href="<?php echo htmlspecialchars($item['link']); ?>" target="_blank" 
                   class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <small class="text-muted"><?php echo date('H:i', strtotime($item['pub_date'])); ?></small>
                    </div>
                    <p class="mb-1"><?php echo htmlspecialchars(mb_substr($item['title'], 0, 60) . '...'); ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Фильтр по дате -->
        <div class="sidebar-widget">
            <h5 class="mb-3"><i class="bi bi-calendar"></i> Новости по дате</h5>
            <form method="GET" action="/">
                <div class="mb-3">
                    <label for="filter-date" class="form-label">Выберите дату:</label>
                    <input type="date" class="form-control" id="filter-date" name="date" 
                           value="<?php echo htmlspecialchars($date ?? date('Y-m-d')); ?>">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Найти
                </button>
            </form>
        </div>
    </div>
</div>