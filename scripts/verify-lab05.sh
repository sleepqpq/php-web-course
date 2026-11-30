#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT/bizflow"
echo "=== Composer ==="
composer validate --no-check-publish
echo "=== PHP syntax ==="
find src tests migrations public -name '*.php' -type f -print0 | xargs -0 -n1 php -l
echo "=== Symfony configuration ==="
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
echo "=== Doctrine mapping and migrations ==="
php bin/console doctrine:schema:validate
php bin/console doctrine:migrations:status
echo "=== Reproducible demo data ==="
php bin/console app:demo:seed
echo "=== Isolated PHPUnit database ==="
APP_ENV=test php bin/console doctrine:database:create --if-not-exists
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
echo "=== PHPUnit ==="
php bin/phpunit
