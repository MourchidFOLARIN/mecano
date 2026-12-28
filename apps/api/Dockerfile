# syntax=docker/dockerfile:1

# Étape 1 : Build des assets frontend (Vite + Tailwind + police Manrope)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# Étape 2 : Dépendances PHP de production (sans paquets dev)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install     --no-dev     --no-interaction     --no-progress     --no-scripts     --prefer-dist     --optimize-autoloader

# Étape 3 : Image finale PHP 8.4 + Apache (compatible VPS Docker, Render, Railway)
FROM php:8.4-apache AS app

RUN apt-get update && apt-get install -y --no-install-recommends     libfreetype6-dev     libicu-dev     libjpeg62-turbo-dev     libpng-dev     libpq-dev     libsqlite3-dev     libwebp-dev     libzip-dev     unzip     && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp     && docker-php-ext-install -j$(nproc)         bcmath         gd         intl         opcache         pdo_mysql         pdo_pgsql         pdo_sqlite         zip     && a2enmod rewrite headers     && rm -rf /var/lib/apt/lists/*

# Durcissement PHP & OPcache production
RUN {     echo "expose_php = Off";     echo "upload_max_filesize = 10M";     echo "post_max_size = 12M";     echo "memory_limit = 256M";     echo "opcache.enable = 1";     echo "opcache.validate_timestamps = 0";     echo "opcache.memory_consumption = 128";     echo "opcache.max_accelerated_files = 10000";     } > /usr/local/etc/php/conf.d/mecano-prod.ini

# Apache pointe sur /var/www/html/public, désactive PHP dans /storage et écoute sur PORT (10000 par défaut)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV PORT=10000
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf     && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf     && printf "ServerTokens Prod\nServerSignature Off\n<Directory /var/www/html/public/storage>\n    php_flag engine off\n    Options -ExecCGI\n</Directory>\n" > /etc/apache2/conf-available/mecano-security.conf     && a2enconf mecano-security

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/mecano-entrypoint

RUN php artisan package:discover --no-interaction \
    && chown -R www-data:www-data bootstrap/cache

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache     && chown -R www-data:www-data storage bootstrap/cache     && chmod -R 775 storage bootstrap/cache

EXPOSE 10000

HEALTHCHECK --interval=30s --timeout=5s --start-period=120s --retries=3     CMD php -r "exit(@file_get_contents('http://127.0.0.1:' . (getenv('PORT') ?: '10000') . '/up') !== false ? 0 : 1);"

ENTRYPOINT ["/usr/local/bin/mecano-entrypoint"]
CMD ["apache2-foreground"]
