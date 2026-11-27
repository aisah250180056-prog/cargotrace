FROM php:8.2-apache

# Install ekstensi pendukung PHP (SQLite, MySQL, Zip)
RUN apt-get update && apt-get install -y \
    libzip-dev zip unzip libsqlite3-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite zip

# Aktifkan Apache mod_rewrite untuk URL Laravel
RUN a2enmod rewrite

# Arahkan Document Root ke folder public Laravel
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Salin seluruh isi proyek ke dalam container
WORKDIR /var/www/html
COPY . /var/www/html

# Install Composer dan dependensi PHP
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install --no-dev --optimize-autoloader

# Atur izin folder storage & database SQLite
RUN mkdir -p /var/www/html/storage/framework/{sessions,views,cache} /var/www/html/storage/logs \
    && touch /var/www/html/database/database.sqlite \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

# Port binding Render & Script Start
EXPOSE 80
CMD bash -c "php artisan config:clear && php artisan migrate:fresh --seed --force && PORT=\${PORT:-80} && sed -i \"s/80/\$PORT/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"