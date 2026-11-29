#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/bizflow"

if ! command -v php >/dev/null 2>&1; then
    echo "ОШИБКА: PHP не найден в PATH." >&2
    exit 1
fi

if ! command -v composer >/dev/null 2>&1; then
    echo "ОШИБКА: Composer не найден в PATH. Установите Composer 2." >&2
    exit 1
fi

if [[ ! -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env.example" "$APP_DIR/.env"
fi

cd "$APP_DIR"

if [[ ! -d vendor ]]; then
    composer install --no-interaction --prefer-dist
fi

composer validate --no-check-publish

if grep -Eq '^APP_SECRET=(replace_with_a_unique_local_secret|ChangeThis.*)$' .env; then
    SECRET="$(php -r 'echo bin2hex(random_bytes(24));')"
    sed -i.bak "s/^APP_SECRET=.*/APP_SECRET=$SECRET/" .env
    rm -f .env.bak
fi

echo "=== PHP syntax ==="
find src tests public -name '*.php' -print0 | xargs -0 -n1 php -l

echo ""
echo "=== Twig templates ==="
php bin/console lint:twig templates

echo ""
echo "=== YAML configuration ==="
php bin/console lint:yaml config

echo ""
echo "=== Symfony container ==="
php bin/console lint:container

echo ""
echo "=== Validator metadata ==="
php bin/console debug:validator App\\Model\\CustomerInput

echo ""
echo "=== Registered routes ==="
php bin/console debug:router

echo ""
echo "=== Functional tests ==="
php bin/phpunit
