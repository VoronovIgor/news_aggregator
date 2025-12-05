# 📰 Новостной агрегатор на PHP 8 / MySQL / Memcached


Полнофункциональная система для автоматического сбора, хранения и отображения новостей из RSS-источников.  
Разработана на PHP 8 с использованием современных технологий.

---

## 🌟 Основные возможности

✅ Автоматический парсинг RSS RIA.ru  
✅ Кэширование через Memcached  
✅ Фильтрация по категориям и дате  
✅ Полнотекстовый поиск + подсветка  
✅ Bootstrap 5 интерфейс  
✅ Пагинация / сортировка  
✅ Статистика и аналитика  
✅ Архивация старых новостей  
✅ Cron-задачи  
✅ Docker-контейнеризация  

---

## 🏗️ Архитектура

src/
├── index.php
├── config/
├── classes/
│ ├── Database.php
│ ├── Cache.php
│ ├── NewsParser.php
│ ├── NewsRepository.php
│ └── Router.php
├── cron/
│ ├── update_news.php
│ └── clear_cache.php
├── templates/
└── assets/


---

## 📋 Требования

- Docker + Docker Compose  
- 2 GB RAM  
- Порты: `8080`, `3306`, `11211`, `8081`

---

## 🚀 Быстрый старт

## 1. Клонирование
```bash
git clone https://github.com/VoronovIgor/news_aggregator
cd news-aggregator

---

## 2 Настройка окружения
cp .env.example .env
При смене доступов, их нужно изменить и в /config/database.php и /config/cache.php

---

## 3. Запуск
docker-compose up -d --build

---

## 4. Проверка
docker-compose ps
docker-compose logs -f php

## Доступы
| Сервис         | URL                                            |
| -------------- | ---------------------------------------------- |
| Веб-приложение | [http://localhost:8080](http://localhost:8080) |
| PHPMyAdmin     | [http://localhost:8081](http://localhost:8081) |
| MySQL          | localhost:3306                                 |
| Memcached      | localhost:11211                                |

## 📊 Структура БД
| Поле                    | Описание       |
| ----------------------- | -------------- |
| id                      | PK             |
| name                    | Название       |
| slug                    | Уникальный код |
| created_at / updated_at | Таймстемпы     |

Таблица news
| Поле                    | Описание          |
| ----------------------- | ----------------- |
| id                      | PK                |
| title                   | Заголовок         |
| description             | Описание          |
| link                    | Уникальная ссылка |
| pub_date                | Дата              |
| category_id             | FK категория      |
| source                  | ria.ru            |
| guid                    | UID               |
| is_active               | Активность        |
| created_at / updated_at | Таймстемпы        |

Индексы
idx_pub_date
idx_category
idx_source
idx_active
FULLTEXT idx_search

### Конфигурация
config/cache.php
define('MEMCACHED_HOST', 'memcached');
define('MEMCACHED_PORT', 11211);
define('CACHE_PREFIX', 'news_aggregator_');
define('CACHE_TTL', 3600);

## ⏱ Cron-задачи
| Скрипт          | Интервал       |
| --------------- | -------------- |
| update_news.php | каждые 5 минут |
| clear_cache.php | каждый час     |

Ручной запуск:
docker-compose exec php php cron/update_news.php
docker-compose exec php php cron/clear_cache.php


### Администрирование
/admin/update-news?password=admin123
/admin/clear-cache?password=admin123

### 🔧 Стек технологий
Backend
PHP 8.2+
PDO
Memcached
SimpleXML
Bootstrap 5
JS 
Docker
Nginx
Cron
