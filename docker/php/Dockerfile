# PHP okruženje za Helpdesk aplikaciju (radi i na Intel/AMD i na Apple Silicon).
FROM php:8.3-cli

# git i unzip trebaju Composer-u; pdo_sqlite je već uključen u osnovnu sliku.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["entrypoint.sh"]
# PHP-ov ugrađeni server (isto što koristi "artisan serve"), pokrenut direktno
# da bi DB_* promenljive iz compose.yaml stigle do aplikacije.
CMD ["sh", "-c", "cd public && exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
