FROM php:8.2-fpm

# Установка системных зависимостей
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    libmemcached-dev \
    && rm -rf /var/lib/apt/lists/*

# Установка расширений PHP
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip xml

# Установка Memcached
RUN pecl install memcached && docker-php-ext-enable memcached

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Создаем директорию приложения
RUN mkdir -p /var/www/html

# Установка рабочей директории
WORKDIR /var/www/html

# Копирование приложения с правильными правами
COPY . .

# Установка прав (www-data уже существует в образе PHP-FPM)
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

USER www-data

EXPOSE 9000
CMD ["php-fpm"]