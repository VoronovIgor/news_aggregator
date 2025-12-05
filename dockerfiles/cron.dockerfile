FROM php:8.2-cli

RUN apt-get update && apt-get install -y \
    cron \
    libzip-dev \
    libxml2-dev \
    libmemcached-dev \
    && docker-php-ext-install pdo_mysql zip xml \
    && pecl install memcached \
    && docker-php-ext-enable memcached

# Копирование крон файла
COPY cron/crontab /etc/cron.d/news-aggregator-cron
RUN chmod 0644 /etc/cron.d/news-aggregator-cron

# Создание лог файла
RUN touch /var/log/cron.log

CMD ["cron", "-f"]