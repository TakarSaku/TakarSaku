FROM php:8.5-apache

# Pasang dependensi sistem & ekstensi PHP untuk Laravel 13 + MySQL
# Catatan: OPcache sudah built-in di PHP 8.5 sehingga tidak perlu di-install ulang
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-install pdo_mysql bcmath zip intl \
    && a2enmod rewrite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Arahkan DocumentRoot Apache ke public/ dan aktifkan .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Salin binary Composer 2 ke dalam container
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html