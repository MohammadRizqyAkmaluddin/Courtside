# STAGE 1: Composer stage (untuk download depedency PHP) #
FROM composer:2.7 AS vendor

WORKDIR /app

# Salin file composer
COPY composer.json composer.lock ./

# Install depedensi tanpa dev-depedencies & optimasi autoloader
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist

# STAGE 2: Production runtime stage #
FROM php:8.2-fpm-alpine

WORKDIR /var/www/html

# Install package OS yang dibutuhkan (Nginx, Supervisor, bash, dll)
RUN apk add --no-cache \
    nginx \
    supervisor \
    bash \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip

# Download Tool 'install-php-extensions' untuk instalasi PHP extension dengan mudah & bersih
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

# Install extension PHP yang dibutuhkan Laravel & Redis
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions pdo_mysql bcmath zip gd opcache redis

# === KITA TAMBAHKAN BARIS INI ===
# Mengaktifkan passthrough environment variables Docker di PHP-FPM
RUN sed -i 's/;clear_env = no/clear_env = no/g' /usr/local/etc/php-fpm.d/www.conf

# Salin konfigurasi custom yang sudah kita buat di step 1
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Salin source code project dengan owner 'www-data' (user standard web server)
COPY --chown=www-data:www-data . .

# Salin folder vendor dari stage composer (builder)
# === KITA PERBAIKI TYPO wwww-data DI SINI ===
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

# Pastikan direktori storage & bootstrap/cache dibuat terlebih dahulu
RUN mkdir -p storage/framework/cache/data \
             storage/framework/sessions \
             storage/framework/views \
             storage/logs \
             bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Storage Link
RUN php artisan storage:link

# Expose port 80 untuk traffic HTTP
EXPOSE 80

# Jalankan supervisor sebagai process manager utama
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]