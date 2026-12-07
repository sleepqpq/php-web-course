#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/bizflow"
cd "$APP_DIR"

run() {
  printf '\n==> %s\n' "$*"
  "$@"
}

[[ -f composer.json ]] || { echo "bizflow/composer.json not found" >&2; exit 1; }
[[ -x bin/console ]] || { echo "Symfony console not found" >&2; exit 1; }
[[ -f vendor/autoload.php ]] || { echo "vendor is missing; run composer install first" >&2; exit 1; }

run composer validate --no-check-publish
run composer audit --no-interaction
run env APP_ENV=test APP_DEBUG=0 php bin/console lint:yaml config
run env APP_ENV=test APP_DEBUG=0 php bin/console lint:twig templates
run env APP_ENV=test APP_DEBUG=0 php bin/console doctrine:schema:validate
run env APP_ENV=test APP_DEBUG=0 php bin/phpunit
run env APP_ENV=prod APP_DEBUG=0 php bin/console lint:container

echo "All configured project checks passed."
