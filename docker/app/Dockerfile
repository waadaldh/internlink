# Server 1 - Application server: Presentation tier + Business tier (API, BL, DAL)
FROM php:8.2-apache

# PDO MySQL driver (cURL is already part of the official PHP image)
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 # let the .htaccess files of each tier block direct access to BL/, DAL/, config/, storage/ ...
 && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo "ServerTokens Prod\nServerSignature Off" > /etc/apache2/conf-enabled/zz-hardening.conf

COPY docker/app/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY internlink/          /var/www/html/internlink/
COPY internlink_business/ /var/www/html/internlink_business/
COPY docker/app/index.php /var/www/html/index.php

RUN mkdir -p /var/www/html/internlink/logs /var/www/html/internlink_business/logs \
 && chown -R www-data:www-data /var/www/html/internlink/logs \
                               /var/www/html/internlink_business/logs \
                               /var/www/html/internlink_business/storage
