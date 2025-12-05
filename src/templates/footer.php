    </div> <!-- Закрываем container -->
    
    <!-- Футер -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-newspaper"></i> Новостной агрегатор</h5>
                    <p>Система автоматического сбора и отображения новостей из различных источников.</p>
                    <p class="mb-0">
                        <small>Использует PHP 8, MySQL, Memcached</small>
                    </p>
                </div>
                <div class="col-md-3">
                    <h5>Навигация</h5>
                    <ul class="list-unstyled">
                        <li><a href="/" class="text-white-50 text-decoration-none">Главная</a></li>
                        <li><a href="/categories" class="text-white-50 text-decoration-none">Категории</a></li>
                        <li><a href="/about" class="text-white-50 text-decoration-none">О проекте</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Статистика</h5>
                    <ul class="list-unstyled">
                        <?php
                        $repository = new NewsRepository();
                        $newsCount = $repository->getNewsCount();
                        ?>
                        <li><span class="text-white-50">Новостей в базе:</span> <?php echo number_format($newsCount); ?></li>
                        <li><span class="text-white-50">Источник:</span> RIA Новости</li>
                        <?php if (Cache::getInstance()->isEnabled()): ?>
                        <li><span class="text-white-50">Кэширование:</span> Включено</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <hr class="mt-3 mb-3" style="border-color: rgba(255,255,255,0.1);">
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="mb-0">
                        <small>&copy; <?php echo date('Y'); ?> Новостной агрегатор. Все права защищены.</small>
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Кастомный JS -->
    <script>
        // Автоматическое скрытие алертов через 5 секунд
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
                alerts.forEach(function(alert) {
                    var bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
        
        // Подтверждение действия
        function confirmAction(message) {
            return confirm(message || 'Вы уверены?');
        }
        
        // Форматирование даты
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('ru-RU', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        // Применяем форматирование ко всем элементам с классом .news-date
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.news-date').forEach(function(element) {
                if (element.dataset.date) {
                    element.textContent = formatDate(element.dataset.date);
                }
            });
        });
    </script>
</body>
</html>