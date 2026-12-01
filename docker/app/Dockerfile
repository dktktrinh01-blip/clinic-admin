# clinic-admin — FrankenPHP (PHP 8.4), khuôn Tools Hub. Hai target: dev (VM 220, code bind-mount) và prod (VM 230).
FROM dunglas/frankenphp:1-php8.4 AS base
# gmp: ký VAPID cho thông báo đẩy web (minishlink/web-push)
RUN install-php-extensions pdo_pgsql pgsql redis intl zip bcmath gd exif pcntl opcache gmp
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip curl \
 && rm -rf /var/lib/apt/lists/*
# Upload file scan giấy tờ / CSV nhập hàng loạt
RUN printf 'upload_max_filesize=20M\npost_max_size=24M\n' > "$PHP_INI_DIR/conf.d/zz-uploads.ini"
WORKDIR /app
EXPOSE 8080

# ---------- dev: code bind-mount ----------
FROM base AS dev
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -m -u ${UID} -g ${GID} app \
 && mkdir -p /data/storage && chown -R app:app /data /config/caddy /data/caddy
USER app
CMD ["frankenphp", "php-server", "--listen", ":8080", "--root", "/app/public"]

# ---------- prod: code nằm trong image ----------
# Chưa dùng Vite: CSS/JS Filament publish bằng `filament:upgrade`; manifest/sw.js PWA là file tĩnh trong public/.
FROM base AS prod
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
ENV APP_ENV=production \
    LOG_CHANNEL=stderr
# 1) Thư viện PHP (layer riêng). packages/ cần trước vì composer path repository (infra/data-api)
COPY composer.json composer.lock ./
COPY packages ./packages
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
# 2) Code + autoload + publish asset Filament
COPY . /app
RUN composer dump-autoload --optimize --no-dev --no-interaction \
 && php artisan package:discover --ansi \
 && php artisan filament:upgrade --ansi \
 && rm -rf storage/framework/cache/data/* storage/framework/views/* bootstrap/cache/*.php \
 && mkdir -p /data/storage \
 && chown -R www-data:www-data /app/storage /app/bootstrap/cache /data /config
COPY docker/app/entrypoint.prod.sh /usr/local/bin/entrypoint.sh
RUN chmod 755 /usr/local/bin/entrypoint.sh
USER www-data
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "php-server", "--listen", ":8080", "--root", "/app/public"]
