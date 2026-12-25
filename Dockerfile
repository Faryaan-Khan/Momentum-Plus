FROM php:8.2-apache
RUN docker-php-ext-install mysqli \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'session.cookie_httponly=1\nsession.cookie_secure=1\nsession.cookie_samesite=Lax\n' > "$PHP_INI_DIR/conf.d/session.ini" \
    && sed -i 's/80/${PORT}/' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf
ENV PORT=10000
EXPOSE 10000
COPY index.php ./
COPY html html
COPY php php
COPY dashboard dashboard
COPY config config
COPY neumorphism-ui-v1.0.0 neumorphism-ui-v1.0.0
