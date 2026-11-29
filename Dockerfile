FROM php:8.2-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=1M\npost_max_size=2M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/studio.ini" \
    && printf '<Directory /var/www/html>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/studio.conf \
    && a2enconf studio

WORKDIR /var/www/html
COPY .htaccess index.php ./
COPY app/ ./app/
COPY config/ ./config/
COPY database/ ./database/
COPY bin/ ./bin/
COPY public/ ./public/
COPY storage/.htaccess storage/.gitkeep ./storage/
RUN chown -R www-data:www-data storage

ENV STUDIO_ENV=production \
    STUDIO_SESSION_DRIVER=database \
    STUDIO_HTTPS=1

EXPOSE 80
CMD ["apache2-foreground"]
