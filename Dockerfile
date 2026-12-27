FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/app/public!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/app/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-enabled/app.conf \
    && printf 'upload_max_filesize=10M\npost_max_size=12M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/app.ini
WORKDIR /var/www/app
COPY . .
RUN chown -R www-data:www-data storage
