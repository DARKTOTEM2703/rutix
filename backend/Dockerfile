FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM dunglas/frankenphp:1-php8.3-alpine
RUN install-php-extensions pdo_pgsql opcache
WORKDIR /app
COPY --from=dependencias /app /app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'upload_max_filesize=4M\npost_max_size=16M\nmemory_limit=256M\n' > "$PHP_INI_DIR/conf.d/rutix.ini" \
 && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/private storage/logs \
 && adduser -D -u 1000 rutix && setcap -r /usr/local/bin/frankenphp \
 && ln -s /secretos/.env /app/.env \
 && chown -R rutix storage bootstrap/cache /data/caddy /config/caddy
USER rutix
# Con 1 CPU FrankenPHP usaría solo 2 hilos; aquí casi todo el tiempo se espera a la red.
ENV SERVER_NAME=:8000 LOG_CHANNEL=stderr FRANKENPHP_CONFIG="num_threads 8"
# La configuración se guarda al arrancar, cuando ya existen las variables de entorno.
CMD ["sh", "-c", "php artisan package:discover --ansi && php artisan config:cache && php artisan route:cache && exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile"]
