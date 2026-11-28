ARG PHP_VERSION

FROM php:${PHP_VERSION}-fpm-alpine

RUN apk --update --no-cache add \
    linux-headers \
    $PHPIZE_DEPS \
    mysql-client \
    postgresql-client \
    postgresql-dev \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    zlib-dev \
    postfix \
    zip \
    socat \
    tzdata \
    && (pecl install xdebug || pecl install xdebug-3.3.0 || pecl install xdebug-3.2.1 || pecl install xdebug-3.1.6 || pecl install xdebug-2.9.8 || pecl install xdebug-2.6.1 || pecl install xdebug-2.5.5) \
    && docker-php-ext-enable xdebug \
    && ( \
      docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp || \
      docker-php-ext-configure gd --with-freetype-dir=/usr/include/ --with-jpeg-dir=/usr/include/ \
    ) \
    && docker-php-ext-install mysqli pdo_mysql pgsql pdo_pgsql gd exif \
    && sed -i 's/listen = 127.0.0.1:9000/listen = 0.0.0.0:9000/' /usr/local/etc/php-fpm.d/www.conf \
    && cp /usr/share/zoneinfo/Asia/Tokyo /etc/localtime \
    && echo "Asia/Tokyo" > /etc/timezone \
    && apk del linux-headers $PHPIZE_DEPS tzdata \
    && rm -rf /tmp/pear \
    && php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && php -r "unlink('composer-setup.php');"

WORKDIR /var/www/html

