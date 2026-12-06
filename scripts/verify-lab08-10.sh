#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/bizflow"

if [[ ! -x "$APP_DIR/bin/console" ]]; then
    echo "Не найден bizflow/bin/console. Запускайте скрипт из корня полного php-web-course." >&2
    exit 1
fi

cd "$APP_DIR"

command -v php >/dev/null || { echo "PHP не найден в PATH." >&2; exit 1; }
command -v composer >/dev/null || { echo "Composer не найден в PATH." >&2; exit 1; }

printf '\n== PHP extensions ==\n'
php -m | grep -Ei '^(gd|fileinfo|pdo_mysql)$' || true
php -r 'if (!extension_loaded("gd") || !extension_loaded("fileinfo") || !extension_loaded("pdo_mysql")) { fwrite(STDERR, "Требуются расширения gd, fileinfo и pdo_mysql.\n"); exit(1); } if (!function_exists("imagewebp")) { fwrite(STDERR, "GD не собран с поддержкой WebP.\n"); exit(1); }'

printf '\n== Composer ==\n'
composer validate --no-check-publish

printf '\n== PHP syntax ==\n'
find src tests migrations -type f -name '*.php' -print0 | xargs -0 -n1 php -l

printf '\n== JavaScript syntax ==\n'
if command -v node >/dev/null; then
    node --check public/js/frontend-basics.js
    node --check ../sandbox/js-basics/app.js
else
    echo "Node.js не найден; JavaScript syntax check пропущен." >&2
fi

printf '\n== Symfony configuration ==\n'
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console debug:router
php bin/console debug:config fos_rest
php bin/console debug:config nelmio_api_doc
php bin/console debug:container media.storage

printf '\n== PHPUnit ==\n'
php bin/phpunit

printf '\nВсе команды verify завершились без ошибки. Миграции этим скриптом не запускаются.\n'
