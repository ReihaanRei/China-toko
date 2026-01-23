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
    && docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd zip

WORKDIR /var/www

COPY . .

# ✅ Copy hasil build vite supaya manifest.json ada
COPY --from=frontend /app/public/build /var/www/public/build

# Permission laravel storage
RUN chown -R www-data:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
