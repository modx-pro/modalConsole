ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql gd zip \
    && rm -rf /var/lib/apt/lists/*

COPY _build/docker/entrypoint.sh /usr/local/bin/modalconsole-entrypoint
RUN chmod +x /usr/local/bin/modalconsole-entrypoint

ENTRYPOINT ["modalconsole-entrypoint"]
CMD ["apache2-foreground"]
