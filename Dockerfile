# 1. Берем готовый образ PHP 8.2 с FPM (FastCGI Process Manager)
FROM php:8.2-fpm-alpine

# 2. Устанавливаем системные зависимости
RUN apk add --no-cache \
    nginx \
    postgresql-dev \ 
    build-base \
    libzip-dev \
    zip \
    curl \
    supervisor

# 3. Устанавливаем расширения PHP
# Нам жизненно необходимо pdo_pgsql для работы с Postgres
RUN docker-php-ext-install pdo pdo_pgsql pdo_sqlite zip bcmath

# 4. Устанавливаем Composer (менеджер пакетов PHP)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Устанавливаем рабочую директорию
WORKDIR /var/www

# 6. Копируем файлы проекта
COPY . .

# 7. Устанавливаем зависимости PHP (Laravel и др.)
RUN composer install --optimize-autoloader --no-dev --no-interaction

# 8. Настраиваем права доступа
# Веб-сервер должен иметь право писать в папки storage и cache
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# 9. Открываем порт, на котором работает FPM
EXPOSE 9000

# 10. Команда для запуска PHP-FPM
CMD ["php-fpm"]