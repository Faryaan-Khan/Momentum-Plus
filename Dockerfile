FROM php:8.4-apache
RUN docker-php-ext-install mysqli opcache \
    && a2enmod headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'session.cookie_secure=1\nexpose_php=0\n' > "$PHP_INI_DIR/conf.d/momentum.ini" \
    && sed -i 's/80/${PORT}/' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf
ENV PORT=10000
EXPOSE 10000
COPY index.php ./
COPY html html
COPY php php
COPY dashboard dashboard
COPY config config
RUN ln -s /var/www/html/config/apache.conf /etc/apache2/conf-enabled/momentum.conf
COPY neumorphism-ui-v1.0.0 neumorphism-ui-v1.0.0
