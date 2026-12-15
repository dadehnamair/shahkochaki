FROM php:8.1-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends msmtp msmtp-mta ca-certificates libwebp-dev libjpeg-dev libpng-dev \
    && docker-php-ext-configure gd --with-webp --with-jpeg \
    && docker-php-ext-install gd pdo_mysql \
    && a2enmod rewrite headers expires deflate remoteip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache.conf /etc/apache2/conf-available/app.conf
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN a2enconf app && chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p /tmp/sessions /var/www/data && chown www-data:www-data /tmp/sessions /var/www/data

COPY --chown=www-data:www-data . /var/www/html/

# یک فایل CSS به‌جای ۷ درخواست جدا (کاهش render-blocking)
RUN cd /var/www/html/css/dark \
    && for f in reset bootstrap-grid.min animations perfect-scrollbar owl.carousel magnific-popup main; do cat "$f.css"; echo; done > bundle.css \
    && chown www-data:www-data bundle.css

ENV DATA_DIR=/var/www/data
VOLUME ["/var/www/data", "/var/www/html/uploads"]
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/robots.txt") === false ? 1 : 0);'

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
