FROM php:8.2-apache-bookworm

# Extensions PHP : mêmes versions que sous XAMPP pour mongodb.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libssl-dev pkg-config unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && pecl install mongodb-2.5.11 \
    && docker-php-ext-enable mongodb \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache ne sert que le dossier public.
# Son journal garde %U (chemin sans le « ? ») : le jeton de mot de passe n'y est pas écrit.
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!access.log combined!access.log "%h %t %m %U %>s %b"!' /etc/apache2/sites-available/000-default.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/nom.conf \
    && a2enconf nom \
    && a2enmod rewrite

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Les dépendances d'abord : cette couche est réutilisée si seul le code change.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader

COPY . .
# public/storage est ignoré par Git : le lien vers les photos ajoutées est créé ici.
RUN composer dump-autoload --optimize \
    && mkdir -p storage/app/public \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache
