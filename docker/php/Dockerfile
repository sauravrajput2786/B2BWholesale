ARG PHP_VERSION=8.2
ARG COMPOSER_VERSION=2.10

FROM composer:${COMPOSER_VERSION} AS composer

FROM php:${PHP_VERSION}-apache

ARG HOST_UID=1000
ARG HOST_GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
        libicu-dev libxml2-dev libxslt1-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath calendar exif gd gettext intl mysqli opcache pcntl pdo_mysql \
        shmop soap sockets sysvmsg sysvsem sysvshm xsl zip \
    && a2enmod rewrite headers expires \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

RUN groupmod -o -g ${HOST_GID} www-data \
    && usermod -o -u ${HOST_UID} www-data

WORKDIR /var/www/html
