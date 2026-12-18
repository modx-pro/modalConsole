ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-apache
ARG PHP_VERSION

ENV DEBIAN_FRONTEND=noninteractive

# PHP 7.4 images are based on an EOL Debian, whose repositories moved to archive.
RUN if [ "$PHP_VERSION" = "7.4" ]; then \
        sed -i -e 's|deb.debian.org|archive.debian.org|g' /etc/apt/sources.list \
        && sed -i -e '/security/d' -e '/-updates/d' /etc/apt/sources.list; \
    fi \
    && apt-get -o Acquire::Check-Valid-Until=false update \
    && apt-get install -y --no-install-recommends unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql gd zip \
    && docker-php-source delete \
    && rm -rf /var/lib/apt/lists/*

COPY _build/docker/entrypoint.sh /usr/local/bin/modalconsole-entrypoint
RUN chmod +x /usr/local/bin/modalconsole-entrypoint

ENTRYPOINT ["modalconsole-entrypoint"]
CMD ["apache2-foreground"]
