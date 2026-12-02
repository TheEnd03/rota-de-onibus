FROM composer:2 AS composer
FROM php:8.5-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libonig-dev libcurl4-openssl-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && (php -m | grep -qx mbstring || docker-php-ext-install mbstring) \
    && (php -m | grep -qx curl || docker-php-ext-install curl) \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .

RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && sed -i 's/Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/\*:80>/*:8080>/; s|DocumentRoot /var/www/html$|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'AllowOverride FileInfo' 'Require all granted' 'FallbackResource /index.php' '</Directory>' 'ServerName localhost' > /etc/apache2/conf-enabled/rota.conf \
    && chown -R www-data:www-data storage bootstrap/cache

COPY deploy/start.sh /usr/local/bin/rota-start
RUN sed -i 's/\r$//' /usr/local/bin/rota-start && chmod +x /usr/local/bin/rota-start
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/rota-start"]
