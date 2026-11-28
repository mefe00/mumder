FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip \
        libicu-dev libzip-dev libonig-dev \
        libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-webp --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" intl gd pdo_mysql mbstring zip exif bcmath pcntl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Panel uploads go up to 50 MB (documents), so PHP must accept more than its 2M/8M defaults.
COPY conf.d/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

ARG UID=1000
ARG GID=1000
RUN groupadd --gid "${GID}" app \
    && useradd --uid "${UID}" --gid "${GID}" --create-home --shell /bin/bash app

WORKDIR /app
USER app
