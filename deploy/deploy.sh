#!/bin/bash
# Déploiement / mise à jour sur alwaysdata (à lancer EN SSH sur le serveur).
# Usage : bash ~/pokemon-memory/deploy/deploy.sh
set -euo pipefail
APP="$HOME/pokemon-memory"
cd "$APP"

git pull --ff-only

composer install --no-dev --optimize-autoloader --no-interaction

# Premier déploiement : .env de production (jamais versionné)
if [ ! -f .env ]; then
  cp .env.example .env
  sed -i \
    -e 's#^APP_ENV=.*#APP_ENV=production#' \
    -e 's#^APP_DEBUG=.*#APP_DEBUG=false#' \
    -e "s#^APP_URL=.*#APP_URL=https://${AD_HOST:?Définir AD_HOST, ex. moncompte.alwaysdata.net}#" \
    -e 's#^LOG_LEVEL=.*#LOG_LEVEL=warning#' \
    .env
  echo "SESSION_SECURE_COOKIE=true" >> .env
  php artisan key:generate --force
  chmod 600 .env   # lisible par le seul propriétaire
fi

touch database/database.sqlite
chmod 600 database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=PokemonSeeder --force   # upsert : sans danger si relancé

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Déploiement OK"
