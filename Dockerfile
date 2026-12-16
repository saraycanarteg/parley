FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev git unzip \
    && docker-php-ext-install pdo_pgsql intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*

RUN pecl install pcov && docker-php-ext-enable pcov

RUN pecl install ev && docker-php-ext-enable ev

RUN docker-php-ext-install opcache \
    && printf 'opcache.enable=1\nopcache.validate_timestamps=1\nopcache.revalidate_freq=10\nopcache.memory_consumption=192\nopcache.max_accelerated_files=20000\nrealpath_cache_size=4096K\nrealpath_cache_ttl=600\n' \
       > /usr/local/etc/php/conf.d/zz-dev-rendimiento.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
