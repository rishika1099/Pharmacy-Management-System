FROM php:8.4-apache

# Only web/ is public. Render sets PORT, and 10000 is its default.
ENV PORT=10000
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i -e 's/\*:80>/*:${PORT}>/' -e 's#/var/www/html#/var/www/pharmacy/web#' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/pharmacy
COPY schema.sql data.sql ./
COPY app app
COPY images images
COPY web web

# Build the sample database now, so a problem fails the build and not the first visit.
RUN php -r 'require "app/lib.php"; db();' && chown -R www-data:www-data .
