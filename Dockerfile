FROM php:8.4-cli

# Extensiones para PostgreSQL, Reverb (pcntl) y utilidades de Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev git unzip \
    && docker-php-ext-install pdo_pgsql intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*

# PCOV mide la cobertura de las pruebas (RNF-10)
RUN pecl install pcov && docker-php-ext-enable pcov

# Jeancarlo: bucle de eventos ev para Reverb. Sin él, ReactPHP usa stream_select, que no pasa de
# 1 024 descriptores (FD_SETSIZE) y el servidor cae con "Too many open files" (RNF-01, 1 000 conexiones)
RUN pecl install ev && docker-php-ext-enable ev

# OPcache para el servidor de desarrollo: sin él PHP recompila Laravel en cada petición, y con el
# proyecto montado desde Windows eso hace lentas todas las pantallas. Revisa cambios cada 10 s:
# revisar más seguido cuesta segundos por petición en el volumen de Windows.
RUN docker-php-ext-install opcache \
    && printf 'opcache.enable=1\nopcache.validate_timestamps=1\nopcache.revalidate_freq=10\nopcache.memory_consumption=192\nopcache.max_accelerated_files=20000\nrealpath_cache_size=4096K\nrealpath_cache_ttl=600\n' \
       > /usr/local/etc/php/conf.d/zz-dev-rendimiento.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
