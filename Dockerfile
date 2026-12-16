# syntax=docker/dockerfile:1

# =============================================================================
# Platform Katalog Digital Produk Lokal - image produksi untuk Render
# (Web Service bertipe Docker).
#
# Multi-stage:
#   1. assets  : build aset frontend Vite + Tailwind CSS (Node.js)
#   2. runtime : Laravel 13 di atas PHP 8.4 + MySQL client, dijalankan oleh
#                docker/entrypoint.sh yang mendengarkan di 0.0.0.0:$PORT.
# =============================================================================

ARG NODE_VERSION=22
ARG PHP_VERSION=8.4

# -----------------------------------------------------------------------------
# Stage 1 - Build aset frontend (Vite + Tailwind CSS)
# -----------------------------------------------------------------------------
FROM node:${NODE_VERSION}-alpine AS assets

WORKDIR /app

# Salin manifest lebih dulu agar layer `npm ci` tetap ter-cache.
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

# Salin sumber aplikasi (mengikuti .dockerignore) lalu build ke public/build.
COPY . .
RUN npm run build

# -----------------------------------------------------------------------------
# Stage 2 - Runtime Laravel 13 (PHP 8.4 CLI) + MySQL client
# -----------------------------------------------------------------------------
FROM php:${PHP_VERSION}-cli-bookworm AS runtime

# Paket sistem:
# - $PHPIZE_DEPS          : toolchain untuk mengompilasi ekstensi PHP
# - default-mysql-client  : MySQL client (mysql, mysqldump) di dalam container
# - libicu-dev            : dependensi ekstensi intl
# - libzip-dev            : dependensi ekstensi zip
# - libpng-dev, libjpeg62-turbo-dev, libwebp-dev, libfreetype6-dev
#                         : dependensi GD dengan dukungan PNG, JPEG, WebP, FreeType
# - unzip                 : dipakai Composer untuk mengekstrak paket dist
RUN apt-get update && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        default-mysql-client \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        unzip \
    && rm -rf /var/lib/apt/lists/*

# Ekstensi PHP. mbstring, openssl, tokenizer, xml, ctype, json, dan fileinfo
# sudah terkompilasi pada image resmi PHP; berikut yang ditambahkan eksplisit:
# pdo_mysql, bcmath, gd (JPEG + WebP + FreeType), zip, intl, opcache, pcntl.
# pcntl dipakai `php artisan serve` agar sinyal SIGTERM dari Render diteruskan
# ke proses server PHP.
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        zip

# Verifikasi build-time: gagalkan build bila ada ekstensi wajib yang hilang.
RUN php -r 'foreach (["pdo_mysql","mbstring","openssl","tokenizer","xml","ctype","json","bcmath","fileinfo","gd","zip","intl"] as $ext) { if (! extension_loaded($ext)) { fwrite(STDERR, "Ekstensi PHP hilang: {$ext}\n"); exit(1); } } $gd = gd_info(); if (empty($gd["JPEG Support"]) || empty($gd["WebP Support"])) { fwrite(STDERR, "GD harus mendukung JPEG dan WebP\n"); exit(1); } echo "OK: ekstensi PHP wajib tersedia (GD + JPEG + WebP).\n";'

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Composer diambil dari image resmi; binary-nya berjalan di atas PHP 8.4 di atas.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Tahap dependensi dipisah agar cache layer tidak invalid saat kode berubah.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader \
    && rm -rf /root/.cache /root/.composer

# Salin kode aplikasi (tanpa vendor/, node_modules/, .env - lihat .dockerignore)
# lalu timpa public/build dengan hasil build stage 1.
COPY . .
COPY --from=assets /app/public/build ./public/build

# Salin seluruh folder docker/ ke dalam image agar berkas pendukung seperti
# ca.pem (CA ISRG Root X1 untuk TiDB Cloud) tersedia di /var/www/html/docker/.
# Gunakan MYSQL_ATTR_SSL_CA=/var/www/html/docker/ca.pem bila penyedia butuh TLS.
COPY docker/ ./docker/

# Autoload produksi + manifest paket Laravel (bootstrap/cache/packages.php).
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Nilai default produksi; Environment Variables di Render akan menimpa nilai ini.
ENV PORT=8080 \
    PHP_CLI_SERVER_WORKERS=4 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
