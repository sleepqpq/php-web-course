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
php bin/console lint:container
echo "=== Doctrine mapping and migrations ==="
php bin/console doctrine:schema:validate
php bin/console doctrine:migrations:status
echo "=== Reproducible demo data ==="
php bin/console app:demo:seed
echo "=== PHPUnit ==="
php bin/phpunit
