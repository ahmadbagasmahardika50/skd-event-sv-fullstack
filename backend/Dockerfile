FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions \
    pdo_pgsql \
    pdo_mysql \
    pdo_sqlite \
    gd \
    mbstring \
    xml \
    bcmath \
    zip \
    intl \
    opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY . .

RUN rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x /app/docker-entrypoint.sh

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV APP_TIMEZONE=Asia/Jakarta
ENV LOG_CHANNEL=stderr
ENV CACHE_STORE=database
ENV SESSION_DRIVER=database
ENV QUEUE_CONNECTION=sync

EXPOSE 8000

ENTRYPOINT ["/app/docker-entrypoint.sh"]
