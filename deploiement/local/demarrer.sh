#!/bin/sh
# Prépare le logiciel avant de lancer le service demandé.
# @author Mecxer Inc. | © 2026 Mecxer Inc.
set -e

mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage

php artisan package:discover --ansi
if [ "$ROLE" = "web" ]; then
    php artisan migrate --force
    # Une seule fois : les comptes de départ, effacés ensuite par l'hôpital, ne doivent pas revenir.
    if [ ! -f storage/app/.installe ]; then
        php artisan db:seed --class=RolesAndPermissionsSeeder --force
        touch storage/app/.installe
    fi
    [ -L public/storage ] || php artisan storage:link
fi
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

if [ "$ROLE" = "web" ]; then
    exec "$@"
fi
# Les autres services n'ont pas besoin des droits d'administration.
exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
