FROM php:8.3-fpm-alpine

WORKDIR /var/www/html

RUN apk add --no-cache \
        bash \
        git \
        curl \
        zip \
        unzip \
        libzip-dev \
        icu-dev \
        libpq-dev \
        oniguruma-dev \
        postgresql-client \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        zip \
        intl \
        bcmath \
    && apk del --no-network --purge .build-deps 2>/dev/null || true

# Синхронизируем www-data с пользователем хоста, чтобы файлы в bind-mount оставались доступны на запись с обеих сторон.
ARG UID=1000
ARG GID=1000
RUN apk add --no-cache shadow \
    && groupmod -g "${GID}" www-data \
    && usermod -u "${UID}" -g "${GID}" www-data \
    && apk del shadow

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

EXPOSE 9000

CMD ["php-fpm"]
