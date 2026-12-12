FROM php:8.3-apache

ENV APP_ENV=demo
WORKDIR /var/www/html

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --chown=www-data:www-data assets/ ./assets/
COPY --chown=www-data:www-data includes/ ./includes/
COPY --chown=www-data:www-data roles/ ./roles/
COPY --chown=www-data:www-data auth.php config.php functions.php index.php login.php health.php ./
COPY docker/entrypoint.sh /usr/local/bin/capstonesystem-entrypoint
COPY docker/init-store.php /usr/local/lib/capstonesystem-init-store.php
COPY includes/demo-accounts.php /usr/local/includes/demo-accounts.php

RUN chmod 0755 /usr/local/bin/capstonesystem-entrypoint \
    && mkdir -p /var/www/html/data \
    && chown www-data:www-data /var/www/html/data

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/capstonesystem-entrypoint"]
