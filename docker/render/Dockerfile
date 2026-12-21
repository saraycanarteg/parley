# Imagen de producción para Render. Se usa la misma para la app y para Reverb;
# docker/render/iniciar.sh decide qué proceso levantar según ROL.

FROM php:8.4-cli AS php

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev git unzip \
    && docker-php-ext-install pdo_pgsql intl zip pcntl opcache \
    && pecl install ev && docker-php-ext-enable ev \
    && rm -rf /var/lib/apt/lists/*

RUN printf 'opcache.enable=1\nopcache.enable_cli=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=128\nopcache.max_accelerated_files=20000\n' \
    > /usr/local/etc/php/conf.d/zz-produccion.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# Con las dependencias de desarrollo porque el seeder usa Faker
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize


FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=php /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    vendor/laravel/framework/src/Illuminate/Pagination/resources/views

# Render pasa las variables del servicio como build args; Vite las fija al compilar
ARG REVERB_APP_KEY
ARG REVERB_HOST
RUN VITE_REVERB_APP_KEY="$REVERB_APP_KEY" VITE_REVERB_WSS_HOST="$REVERB_HOST" npm run build


FROM php

COPY --from=assets /app/public/build public/build

RUN mkdir -p storage/app/public/fotos storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chmod -R 775 storage bootstrap/cache

ENV PHP_CLI_SERVER_WORKERS=4

CMD ["sh", "docker/render/iniciar.sh"]
