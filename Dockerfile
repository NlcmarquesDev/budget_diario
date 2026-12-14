FROM php:8.5-apache

# zip: exportar para Excel · gmp: acelera as notificações (Web Push)
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libgmp-dev unzip \
 && docker-php-ext-install zip gmp \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/app/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf

WORKDIR /var/www/app
COPY composer.json ./
RUN composer install --no-dev --no-interaction --optimize-autoloader
COPY . .
RUN mkdir -p data && chown -R www-data:www-data data
