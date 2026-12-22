FROM php:8.3-fpm-bookworm

ARG DEBIAN_MIRROR=https://mirror.arvancloud.ir
ARG DEBIAN_SECURITY_MIRROR=https://mirror.arvancloud.ir

RUN sed -i \
    -e "s|http://deb.debian.org/debian-security|${DEBIAN_SECURITY_MIRROR}/debian-security|g" \
    -e "s|http://deb.debian.org/debian|${DEBIAN_MIRROR}/debian|g" \
    /etc/apt/sources.list.d/debian.sources

RUN apt-get -o Acquire::Retries=2 \
    -o Acquire::http::Timeout=15 \
    -o Acquire::https::Timeout=15 \
    -o APT::Update::Error-Mode=any update \
    && apt-get install -y --no-install-recommends \
        unzip \
        git \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo_mysql

COPY --from=composer/composer:2-bin /composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-plugins --no-scripts \
    && test -f vendor/autoload.php
