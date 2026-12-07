#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/bizflow"
REMOTE="${DEPLOY_REMOTE:-origin}"
BRANCH="${DEPLOY_BRANCH:-main}"
HEALTH_URL="${HEALTH_URL:-https://example.com/health}"

fail() { echo "DEPLOY FAILED: $*" >&2; exit 1; }
[[ -d "$ROOT_DIR/.git" ]] || fail "run from a Git working copy"
[[ -d "$APP_DIR" ]] || fail "bizflow directory not found"
[[ -z "$(git -C "$ROOT_DIR" status --porcelain)" ]] || fail "working tree must be clean before deployment"
[[ "${APP_ENV:-}" == "prod" ]] || fail "export APP_ENV=prod"
[[ "${APP_DEBUG:-}" == "0" ]] || fail "export APP_DEBUG=0"

PREVIOUS="$(git -C "$ROOT_DIR" rev-parse HEAD)"
mkdir -p "$APP_DIR/var/deploy"
printf '%s\n' "$PREVIOUS" > "$APP_DIR/var/deploy/previous-release.txt"
chmod 600 "$APP_DIR/var/deploy/previous-release.txt"

echo "Fetching $REMOTE/$BRANCH ..."
git -C "$ROOT_DIR" fetch "$REMOTE" "$BRANCH"
git -C "$ROOT_DIR" pull --ff-only "$REMOTE" "$BRANCH"

# Install the locked dependency tree in a staging/release checkout so PHPUnit and the gate are available.
# The gate uses DATABASE_URL_TEST and must never connect to the production database.
cd "$APP_DIR"
composer install --no-interaction --prefer-dist
"$ROOT_DIR/deploy/pre-deploy-check.sh"

# Back up the DB before applying migrations; configure MYSQL_* variables in the secret store.
"$ROOT_DIR/deploy/backup-database.sh"

cd "$APP_DIR"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup
APP_ENV=prod APP_DEBUG=0 php bin/console asset-map:compile

command -v curl >/dev/null 2>&1 || fail "curl is required for health check"
RESPONSE="$(curl --fail --silent --show-error --max-time 15 "$HEALTH_URL")" || fail "health endpoint request failed"
printf '%s' "$RESPONSE" | grep -q '"status":"ok"' || fail "health endpoint did not return status=ok"
echo "Deployment completed. Previous release: $PREVIOUS"
