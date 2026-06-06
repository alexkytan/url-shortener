FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        git \
        unzip \
    && docker-php-ext-install pdo pdo_mysql \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock* ./
RUN composer install --no-dev --optimize-autoloader --no-scripts 2>/dev/null || true

COPY . .

RUN composer install --no-dev --optimize-autoloader 2>/dev/null || true
