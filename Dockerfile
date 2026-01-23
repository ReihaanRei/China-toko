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
# 2) BACKEND PHP
# =========================
FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git unzip zip libpng-dev libonig-dev libxml2-dev libzip-dev libpq-dev \
    && docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd zip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www

# ✅ Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# copy project
COPY . .

# ✅ INI YANG KURANG (WAJIB ADA)
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

# copy vite build output
COPY --from=frontend /app/public/build /var/www/public/build

# ✅ buat folder storage framework & set permission
RUN mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs \
    && chown -R www-data:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
