FROM php:8.4-apache AS runtime

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev unzip git curl \
    && docker-php-ext-install pdo pdo_pgsql opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-progress --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative

RUN rm -f /etc/apache2/sites-enabled/000-default.conf \
    && cp docker/apache/yourtrip.conf /etc/apache2/sites-available/yourtrip.conf \
    && ln -s /etc/apache2/sites-available/yourtrip.conf /etc/apache2/sites-enabled/yourtrip.conf \
    && a2enmod rewrite headers expires

ENV APP_ENV=prod APP_DEBUG=0

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://localhost/health || exit 1

CMD ["apache2-foreground"]
