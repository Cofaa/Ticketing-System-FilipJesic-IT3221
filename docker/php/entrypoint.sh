#!/bin/sh
# Priprema aplikacije pri pokretanju kontejnera: zavisnosti, .env, ključ, migracije, demo podaci.
set -e

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

php artisan migrate --force

# Demo podaci se unose samo kada je baza prazna (prvo pokretanje).
if [ "$(php artisan tinker --execute 'echo \App\Models\User::count();')" = "0" ]; then
    php artisan db:seed --force
fi

exec "$@"
