# Tahap 1: vendor Composer, dipakai tahap aset (theme.css mengimpor CSS dari vendor/filament).
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs

# Tahap 2: bangun aset Vite (tema admin) agar public/build/manifest.json ada di image.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM php:8.3.27-apache-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PORT=8080

# Ekstensi wajib Laravel 13 + Filament + unggah media (intl, mbstring,
# pdo_mysql, pdo_pgsql, fileinfo, gd, zip, openssl, curl) dan dukungan runtime Apache.
# pdo_pgsql + libpq-dev dipakai bila database production PostgreSQL (Render).
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libonig-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
        libzip-dev \
        libpq-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" intl mbstring pdo_mysql pdo_pgsql gd zip bcmath exif opcache \
    && rm -rf /var/lib/apt/lists/*

# Paksa hanya mpm_prefork (mod_php) yang aktif; hindari konflik MPM di SaaS/VM.
RUN a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true; \
    rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; \
    a2enmod mpm_prefork rewrite headers expires; \
    echo "ServerName localhost" >> /etc/apache2/apache2.conf

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

# Konfigurasi PHP produksi: batas unggah 64M/80M sesuai kebutuhan admin CMS.
COPY docker/php.ini /usr/local/etc/php/conf.d/99-octa.ini

# Document root diarahkan ke public/ dan eksekusi PHP di folder uploads diblokir.
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html

COPY --from=assets /app/public/build /var/www/html/public/build

# APP_ENV=local hanya untuk langkah build (tanpa .env/rahasia). Saat runtime
# container memakai APP_ENV=production dan memeriksa konfigurasi wajib.
RUN APP_ENV=local composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress \
    && APP_ENV=local php artisan filament:assets --no-interaction \
    && rm -f /usr/local/bin/composer \
    && mkdir -p \
        /var/www/uploads-seed \
        storage/app/private/livewire-tmp \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/cache/locks \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        public/uploads \
    && cp -a public/uploads/. /var/www/uploads-seed/ \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && chmod +x start.sh

EXPOSE 8080

# Jalankan sebagai root hanya untuk menyiapkan izin folder & port Apache, lalu
# Apache menurunkan worker ke www-data. start.sh memeriksa konfigurasi production.
CMD ["/bin/bash", "/var/www/html/start.sh"]
