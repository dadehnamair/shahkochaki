FROM php:8.1-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends msmtp msmtp-mta ca-certificates \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers expires deflate remoteip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache.conf /etc/apache2/conf-available/app.conf
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN a2enconf app && chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p /tmp/sessions && chown www-data:www-data /tmp/sessions

COPY --chown=www-data:www-data . /var/www/html/

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/") === false ? 1 : 0);'

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
