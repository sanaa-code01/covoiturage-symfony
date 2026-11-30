#!/bin/sh
set -e

if [ ! -f vendor/autoload.php ]; then
  runuser -u www-data -- composer install --no-interaction --prefer-dist
fi

if ls migrations/*.php >/dev/null 2>&1; then
  runuser -u www-data -- php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
fi

exec "$@"
