FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/uploads/avatars /var/www/html/uploads/certificates \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod +x /var/www/html/docker-entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
