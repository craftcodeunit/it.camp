FROM php:8.2-fpm-alpine

RUN apk add --no-cache --progress \
    bash \
    build-base \
    git \
    unzip \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    zlib-dev \
    curl \
    gnupg \
    autoconf \
    make \
    file \
    mariadb-connector-c-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-configure zip \
    && docker-php-ext-install pdo pdo_mysql zip intl opcache \
    && pecl install apcu && docker-php-ext-enable apcu \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && curl -sS https://get.symfony.com/cli/installer | bash \
    && (mv /root/.symfony*/bin/symfony /usr/local/bin/symfony 2>/dev/null || mv /root/.symfony-cli/bin/symfony /usr/local/bin/symfony 2>/dev/null || true) \
    && git config --global user.email "ivanov.vladimir.v@yandex.ru" \
    && git config --global user.name "Vladimir Ivanov"

WORKDIR /var/www/html

COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint-crm.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-crm.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint-crm.sh"]
CMD ["php-fpm"]