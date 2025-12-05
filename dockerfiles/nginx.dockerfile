FROM nginx:alpine

# Копирование конфигурации Nginx
COPY nginx/default.conf /etc/nginx/conf.d/default.conf

# Установка прав для статических файлов
RUN chown -R nginx:nginx /var/cache/nginx && \
    chmod -R 755 /var/cache/nginx

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]