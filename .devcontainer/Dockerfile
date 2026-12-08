FROM mcr.microsoft.com/devcontainers/php:8.5-trixie

USER root

COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql soap zip \
    && rm -rf /var/lib/apt/lists/*

RUN printf '%s\n' \
    'xdebug.mode=debug' \
    'xdebug.start_with_request=trigger' \
    'xdebug.client_host=127.0.0.1' \
    'xdebug.client_port=9003' \
    > /usr/local/etc/php/conf.d/zz-cashboard-xdebug.ini