# =========================
# 1) FRONTEND BUILD (VITE)
# =========================
FROM node:20-alpine AS frontend
WORKDIR /app

COPY package*.json ./
RUN npm install

COPY . .
RUN npm run build


# =========================
# 2) BACKEND PHP (Laravel)
# =========================
FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git unzip zip curl \
    libpng-dev libonig-dev libxml2-dev libzip-dev libpq-dev \
    && docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd zip \
    && rm -rf /var/lib/apt/lists/*

# ✅ install Xdebug untuk coverage
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# ✅ install phpcov untuk generate HTML report
RUN curl -L -o /usr/local/bin/phpcov https://phar.phpunit.de/phpcov.phar \
    && chmod +x /usr/local/bin/phpcov

WORKDIR /var/www

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY . .

RUN composer install --no-interaction --prefer-dist --optimize-autoloader

COPY --from=frontend /app/public/build /var/www/public/build

RUN mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs \
    && chown -R www-data:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
