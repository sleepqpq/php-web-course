#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$ROOT_DIR/bizflow/var/backups}"
: "${MYSQL_HOST:?Set MYSQL_HOST}"
: "${MYSQL_DATABASE:?Set MYSQL_DATABASE}"
: "${MYSQL_USER:?Set MYSQL_USER}"
: "${MYSQL_PASSWORD:?Set MYSQL_PASSWORD through the secret store}"
[[ "$MYSQL_DATABASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "MYSQL_DATABASE must contain only letters, digits and underscore" >&2; exit 1; }
command -v mysqldump >/dev/null 2>&1 || { echo "mysqldump not found" >&2; exit 1; }
command -v gzip >/dev/null 2>&1 || { echo "gzip not found" >&2; exit 1; }

mkdir -p "$BACKUP_DIR" "$ROOT_DIR/bizflow/var"
chmod 700 "$BACKUP_DIR" "$ROOT_DIR/bizflow/var"
umask 077
CREDENTIALS_FILE="$(mktemp "${TMPDIR:-/tmp}/bizflow-mysql-client.XXXXXX")"
cleanup() { rm -f "$CREDENTIALS_FILE" "${TEMP_OUTPUT:-}"; }
trap cleanup EXIT

escape_option() {
  local value="$1"
  value="${value//\\/\\\\}"
  value="${value//\"/\\\"}"
  value="${value//$'\n'/\\n}"
  value="${value//$'\r'/\\r}"
  printf '"%s"' "$value"
}
{
  printf '[client]\n'
  printf 'host=%s\n' "$(escape_option "$MYSQL_HOST")"
  printf 'user=%s\n' "$(escape_option "$MYSQL_USER")"
  printf 'password=%s\n' "$(escape_option "$MYSQL_PASSWORD")"
} > "$CREDENTIALS_FILE"
chmod 600 "$CREDENTIALS_FILE"
unset MYSQL_PASSWORD

STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUTPUT="$BACKUP_DIR/${MYSQL_DATABASE}-${STAMP}.sql.gz"
TEMP_OUTPUT="$OUTPUT.tmp"

mysqldump --defaults-extra-file="$CREDENTIALS_FILE" \
  --single-transaction --routines --triggers --hex-blob \
  "$MYSQL_DATABASE" | gzip -9 > "$TEMP_OUTPUT"
[[ -s "$TEMP_OUTPUT" ]] || { echo "Backup file is empty" >&2; exit 1; }
gzip -t "$TEMP_OUTPUT"
chmod 600 "$TEMP_OUTPUT"
mv "$TEMP_OUTPUT" "$OUTPUT"
echo "Database backup created: $OUTPUT"
