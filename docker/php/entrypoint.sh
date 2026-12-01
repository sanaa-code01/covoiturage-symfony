#!/bin/sh
# Démarrage du conteneur PHP : tout ce qu'il faut pour que « docker compose up » suffise.
set -e

# 1. Dépendances PHP (premier démarrage, le dossier vendor/ n'est pas dans Git)
if [ ! -f vendor/autoload.php ]; then
  echo "[entrypoint] Installation des dépendances Composer (première fois, quelques minutes)…"
  runuser -u www-data -- composer install --no-interaction --prefer-dist
fi

# 2. Schéma de la base : migrations Doctrine
echo "[entrypoint] Application des migrations…"
runuser -u www-data -- php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# 3. Données de démonstration, uniquement si la base est vide
runuser -u www-data -- php bin/console app:demo:init

# 4. Base de test prête pour « php bin/phpunit »
runuser -u www-data -- php bin/console --env=test doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "[entrypoint] Application prête sur http://localhost:8080"
exec "$@"
