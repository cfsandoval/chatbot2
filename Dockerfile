FROM php:8.3-apache

# Dependencias del sistema y utilidades (incluye poppler-utils para pdftotext)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    poppler-utils \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        pdo_mysql \
        mbstring \
        zip \
        gd \
        xml \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configurar DocumentRoot en /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Instalar dependencias PHP primero para aprovechar caché de Docker
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copiar código fuente
COPY . .

# Permisos para almacenamiento fuera del document root
RUN mkdir -p storage/uploads storage/logs \
    && chown -R www-data:www-data storage

COPY docker/entrypoint.sh /usr/local/bin/tutorbot-entrypoint.sh
RUN chmod +x /usr/local/bin/tutorbot-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/tutorbot-entrypoint.sh"]
