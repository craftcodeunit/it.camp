#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
  cat > .env <<'EOF'
APP_ENV=dev
APP_DEBUG=1
APP_SECRET=driftwood-local-secret
DATABASE_URL="mysql://driftwood:driftwood@db:3306/driftwood?serverVersion=8.0"
DEFAULT_URI=http://local.driftwood.it.camp
EOF
fi

if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
  composer install --prefer-dist --no-interaction --optimize-autoloader
fi

mkdir -p var/cache var/log
chown -R www-data:www-data var 2>/dev/null || true

if [ -f vendor/autoload.php ]; then
  php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
  php bin/console app:seed --no-interaction
  chown -R www-data:www-data var 2>/dev/null || true
fi

exec docker-php-entrypoint "$@"
