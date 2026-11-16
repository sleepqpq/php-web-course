FROM php:8.5-cli

RUN docker-php-ext-install pdo_mysql mysqli

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
COPY plain-php/ ./

EXPOSE 8000
CMD ["sh", "-lc", "composer install --no-interaction --prefer-dist && exec php -S 0.0.0.0:8000 -t public"]
