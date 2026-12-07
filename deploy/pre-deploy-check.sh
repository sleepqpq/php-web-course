#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/bizflow"

fail() { echo "PRE-DEPLOY BLOCKED: $*" >&2; exit 1; }

[[ "${APP_ENV:-}" == "prod" ]] || fail "APP_ENV must be exported as prod"
[[ "${APP_DEBUG:-}" == "0" ]] || fail "APP_DEBUG must be exported as 0"
[[ -n "${APP_SECRET:-}" && ${#APP_SECRET} -ge 32 ]] || fail "APP_SECRET is missing or too short"
[[ -n "${DATABASE_URL:-}" ]] || fail "production DATABASE_URL is not exported"
[[ "$DATABASE_URL" != *replace_with_* ]] || fail "production DATABASE_URL still contains a placeholder"
[[ -n "${DATABASE_URL_TEST:-}" ]] || fail "DATABASE_URL_TEST is required; tests must never run against the production DB"
[[ "$DATABASE_URL_TEST" != *replace_with_* ]] || fail "DATABASE_URL_TEST still contains a placeholder"
[[ -d "$APP_DIR/public" && -f "$APP_DIR/public/index.php" ]] || fail "Symfony public/ front controller is missing"
[[ -f "$ROOT_DIR/.gitignore" ]] || fail "root .gitignore is missing"
for ignore_rule in '/bizflow/.env' '/bizflow/vendor/' '/bizflow/var/'; do
  grep -Fq "$ignore_rule" "$ROOT_DIR/.gitignore" || fail ".gitignore is missing required rule: $ignore_rule"
done
mkdir -p "$APP_DIR/var" || fail "cannot create bizflow/var runtime directory"
[[ -w "$APP_DIR/var" ]] || fail "bizflow/var must be writable by the deployment user"
[[ -f "$APP_DIR/public/index.php" && -r "$APP_DIR/public/index.php" ]] || fail "public/index.php must be readable"

if git -C "$ROOT_DIR" ls-files | grep -E '(^|/)\.env($|\.)' | grep -vE '\.env\.example$'; then
  fail "tracked .env file(s) detected; remove secrets from Git index"
fi

for path in .env .env.local .env.prod .env.prod.local; do
  if [[ -f "$APP_DIR/$path" && -L "$APP_DIR/$path" ]]; then
    fail "$path must not be a symlink"
  fi
done

[[ -x "$ROOT_DIR/scripts/check-project.sh" || -f "$ROOT_DIR/scripts/check-project.sh" ]] || fail "scripts/check-project.sh is missing"

cd "$APP_DIR"
env DATABASE_URL="$DATABASE_URL_TEST" composer check

echo "Pre-deploy gate passed."
