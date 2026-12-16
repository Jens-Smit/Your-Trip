# mirror.gcr.io spiegelt Docker Hub und vermeidet 429-Ratelimits (Shared Runner / VPS)
FROM mirror.gcr.io/library/php:8.4-fpm AS runtime

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx libpq-dev unzip git curl \
    && docker-php-ext-install pdo pdo_pgsql opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=mirror.gcr.io/library/composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-progress --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative

COPY docker/nginx/yourtrip.conf /etc/nginx/sites-available/yourtrip.conf
RUN rm -f /etc/nginx/sites-enabled/default \
    && ln -s /etc/nginx/sites-available/yourtrip.conf /etc/nginx/sites-enabled/yourtrip.conf \
    && mkdir -p /var/www/app/var/cache /var/www/app/var/log \
    && chown -R www-data:www-data /var/www/app/var

COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENV APP_ENV=prod APP_DEBUG=0

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://localhost/health || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["web"]
