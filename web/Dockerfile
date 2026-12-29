# syntax=docker/dockerfile:1.7

# ============================================================================
# Runtime base - PHP base used by Composer and the runtime
# ============================================================================
FROM php:8.4-fpm-alpine AS php-base

ENV APP_ENV=production \
    APP_DEBUG=false \
    PHP_OPCACHE_ENABLE=1

RUN apk add --no-cache \
        nginx \
        supervisor \
        curl \
        tzdata \
        libpq \
        libjpeg-turbo \
        libpng \
        libwebp \
        icu-libs \
        libzip \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        icu-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        pdo_pgsql \
        gd \
        exif \
        bcmath \
        intl \
        zip \
        opcache \
        pcntl \ 
    && apk del .build-deps \
    && rm -rf /tmp/*

WORKDIR /app

FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY web/composer.json web/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

COPY web/ .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

# ============================================================================
# Build frontend assets (Vite + Tailwind)
# ============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY web/package.json web/package-lock.json ./
RUN npm ci --ignore-scripts

COPY web/vite.config.js ./
COPY web/resources ./resources
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
RUN npm run build


FROM php-base AS runtime

# Konfigurasi runtime dan helper bucket.
COPY <<'PHP_INI' /usr/local/etc/php/conf.d/99-maxport.ini
; Konfigurasi PHP untuk runtime produksi MAXPORT.

memory_limit = 256M
max_execution_time = 60

upload_max_filesize = 20M
; Delapan gambar produk masing-masing 10 MB dalam satu unggahan.
post_max_size = 85M

expose_php = Off
date.timezone = UTC

; OPcache: kode di dalam image tidak pernah berubah, jadi validasi timestamp dimatikan.
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
opcache.save_comments = 1

; Laravel menulis lognya sendiri; error PHP diarahkan ke stderr container.
log_errors = On
error_log = /dev/stderr
display_errors = Off
PHP_INI

COPY <<'PHP_FPM' /usr/local/etc/php-fpm.d/zz-maxport.conf
[www]
user = www-data
group = www-data

listen = 127.0.0.1:9000

pm = dynamic
pm.max_children = 20
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500

clear_env = no

catch_workers_output = yes
decorate_workers_output = no
php_admin_flag[log_errors] = on
PHP_FPM

COPY <<'NGINX' /etc/nginx/nginx.conf
user www-data;
worker_processes auto;
pid /run/nginx.pid;
daemon off;

events {
    worker_connections 1024;
}

http {
    include       /etc/nginx/mime.types;
    default_type  application/octet-stream;

    sendfile      on;
    tcp_nopush    on;
    tcp_nodelay   on;
    server_tokens off;

    client_max_body_size 85m;
    keepalive_timeout    30;

    gzip              on;
    gzip_vary         on;
    gzip_min_length   1024;
    gzip_proxied      any;
    gzip_types        text/plain text/css text/xml application/json application/javascript
                      application/xml+rss image/svg+xml;

    # Caddy yang menangani TLS, jadi log cukup ke stdout/stderr container.
    access_log /dev/stdout;
    error_log  /dev/stderr warn;

    server {
        listen 8080;
        server_name _;
        root /app/public;
        index index.php;

        charset utf-8;

        # Aset hasil build Vite — di-hash, jadi aman di-cache lama.
        location /build/ {
            expires 1y;
            add_header Cache-Control "public, immutable";
            try_files $uri =404;
        }

        location = /favicon.ico { access_log off; log_not_found off; }
        location = /robots.txt  { access_log off; log_not_found off; }

        location / {
            try_files $uri $uri/ /index.php?$query_string;
        }

        # WebSocket chat (Laravel Reverb). Hanya /app/ yang dibuka ke luar;
        # API publish (/apps/) dipakai Laravel lewat localhost.
        location /app/ {
            proxy_pass http://127.0.0.1:8081;
            proxy_http_version 1.1;
            proxy_set_header Host $http_host;
            proxy_set_header Upgrade $http_upgrade;
            proxy_set_header Connection "upgrade";
            proxy_read_timeout 3600;
        }

        location ~ \.php$ {
            fastcgi_pass 127.0.0.1:9000;
            fastcgi_index index.php;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            fastcgi_param HTTP_PROXY "";
            fastcgi_hide_header X-Powered-By;
            fastcgi_read_timeout 60;
        }

        # Jangan layani file tersembunyi (kecuali .well-known untuk ACME).
        location ~ /\.(?!well-known).* {
            deny all;
        }
    }
}
NGINX

COPY <<'SUPERVISOR' /etc/supervisor/supervisord.conf
[supervisord]
nodaemon=true
user=root
logfile=/dev/null
logfile_maxbytes=0
pidfile=/run/supervisord.pid

[program:php-fpm]
command=php-fpm --nodaemonize
autostart=true
autorestart=true
startretries=3
priority=10
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0

[program:nginx]
command=nginx
autostart=true
autorestart=true
startretries=3
priority=20
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0

[program:reverb]
command=php /app/artisan reverb:start --host=127.0.0.1 --port=8081
user=www-data
autostart=true
autorestart=true
startretries=3
priority=30
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0
SUPERVISOR

COPY <<'BUCKET_PHP' /usr/local/bin/ensure-media-bucket.php
<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Storage;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('filesystems.default') !== 's3' && config('filesystems.documents_disk') !== 's3') {
    return;
}

$client = Storage::disk('s3')->getClient();
$bucket = ['Bucket' => config('filesystems.disks.s3.bucket')];

if (! $client->doesBucketExistV2($bucket['Bucket'], false)) {
    $client->createBucket($bucket);
}

$client->headBucket($bucket);
BUCKET_PHP

# Kode aplikasi + hasil build
COPY --chown=www-data:www-data web/ .
COPY --from=vendor  --chown=www-data:www-data /app/vendor       ./vendor
COPY --from=assets  --chown=www-data:www-data /app/public/build ./public/build

# Nginx berjalan sebagai www-data dan menaruh unggahan serta respons besar di folder sementara ini.
RUN chown -R www-data:www-data /var/lib/nginx

# .env tidak ikut ke dalam image — konfigurasi disuntikkan lewat environment.
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 8080

# Docker Compose menggunakan port internal 8080.
HEALTHCHECK --interval=15s --timeout=5s --start-period=25s --retries=5 \
    CMD curl -fsS "http://127.0.0.1:8080/up" || exit 1

CMD ["supervisord", "-c", "/etc/supervisor/supervisord.conf"]
