FROM php:8.6-cli-trixie

COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        sudo \
        unzip \
        libicu-dev \
        libonig-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl mbstring pdo_pgsql soap zip \
    && groupadd --gid 1000 vscode \
    && useradd --uid 1000 --gid vscode --create-home --shell /bin/bash vscode \
    && printf '%s\n' 'vscode ALL=(root) NOPASSWD:ALL' > /etc/sudoers.d/vscode \
    && chmod 0440 /etc/sudoers.d/vscode \
    && rm -rf /var/lib/apt/lists/*

# Xdebug 3.6 adds PHP 8.6 support.
RUN mkdir -p /tmp/xdebug \
    && curl -fsSL https://xdebug.org/files/xdebug-3.6.0alpha1.tgz | tar xz --strip-components=1 -C /tmp/xdebug \
    && cd /tmp/xdebug \
    && phpize \
    && ./configure --enable-xdebug \
    && make -j"$(nproc)" \
    && make install \
    && docker-php-ext-enable xdebug \
    && cd / \
    && rm -rf /tmp/xdebug

RUN printf '%s\n' \
    'xdebug.mode=debug' \
    'xdebug.start_with_request=trigger' \
    'xdebug.client_host=127.0.0.1' \
    'xdebug.client_port=9003' \
    > /usr/local/etc/php/conf.d/zz-cashboard-xdebug.ini

COPY --from=ghcr.io/symfony-cli/symfony-cli:5.22.0 /usr/local/bin/symfony /usr/local/bin/symfony
