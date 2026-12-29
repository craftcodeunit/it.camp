FROM php:8.2-fpm-alpine

RUN apk add --no-cache --progress \
    bash \
    git \
    unzip \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    curl \
    && docker-php-ext-configure intl \
    && docker-php-ext-install pdo pdo_mysql intl opcache \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www/html

COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint-shop.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-shop.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint-shop.sh"]
CMD ["php-fpm"]
