#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BIZFLOW_DIR="$ROOT_DIR/bizflow"

fail() {
    printf '\n[ОШИБКА] %s\n' "$1" >&2
    exit 1
}

section() {
    printf '\n\n========== %s ==========\n' "$1"
}

command -v php >/dev/null 2>&1 || fail "PHP не найден в PATH. Установите PHP 8.2 или новее."
command -v composer >/dev/null 2>&1 || fail "Composer не найден в PATH. Установите Composer 2."
[[ -d "$BIZFLOW_DIR" ]] || fail "Каталог bizflow/ не найден. Запустите скрипт из проекта php-web-course."

PHP_VERSION="$(php -r 'echo PHP_VERSION;')"
PHP_MAJOR="${PHP_VERSION%%.*}"
PHP_MINOR="$(php -r '[$major, $minor] = array_map("intval", explode(".", PHP_VERSION)); echo $minor;')"
if (( PHP_MAJOR < 8 || (PHP_MAJOR == 8 && PHP_MINOR < 2) )); then
    fail "Нужен PHP 8.2 или новее; обнаружен $PHP_VERSION."
fi

# Create a local env file only when it does not exist. Never overwrite local settings.
if [[ ! -f "$BIZFLOW_DIR/.env" ]]; then
    [[ -f "$BIZFLOW_DIR/.env.example" ]] || fail "Нет bizflow/.env и шаблона bizflow/.env.example."
    cp "$BIZFLOW_DIR/.env.example" "$BIZFLOW_DIR/.env"
    printf '[OK] Создан bizflow/.env из шаблона.\n'
else
    printf '[OK] Существующий bizflow/.env сохранён без перезаписи.\n'
fi

# Replace only the documented placeholder; leave any user-provided secret untouched.
if grep -q '^APP_SECRET=replace_with_a_unique_local_secret$' "$BIZFLOW_DIR/.env"; then
    php -r '$p=$argv[1]; $s=file_get_contents($p); $s=preg_replace("/^APP_SECRET=.*/m", "APP_SECRET=".bin2hex(random_bytes(32)), $s, 1); file_put_contents($p, $s);' "$BIZFLOW_DIR/.env"
    printf '[OK] Для локальной среды сгенерирован случайный APP_SECRET.\n'
fi

[[ -f "$BIZFLOW_DIR/composer.lock" ]] || fail "bizflow/composer.lock не найден: сначала восстановите lock-файл зависимостей."

section "Установка зависимостей (composer install)"
(
    cd "$BIZFLOW_DIR"
    composer install --no-interaction --prefer-dist
)

[[ -f "$BIZFLOW_DIR/vendor/autoload.php" ]] || fail "Composer не создал vendor/autoload.php."

section "Проверка Composer"
(
    cd "$BIZFLOW_DIR"
    composer validate --no-check-publish
    composer check-platform-reqs
)

section "Синтаксис PHP"
find \
    "$ROOT_DIR/sandbox/php-basics" \
    "$ROOT_DIR/plain-php/src" \
    "$ROOT_DIR/plain-php/tests" \
    "$ROOT_DIR/plain-php/public" \
    "$BIZFLOW_DIR/src" \
    "$BIZFLOW_DIR/tests" \
    "$BIZFLOW_DIR/config" \
    "$BIZFLOW_DIR/bin" \
    "$BIZFLOW_DIR/public" \
    -type f -name '*.php' -print0 | xargs -0 -n 1 php -l

section "Запуск CLI-примеров PHP Basics"
php "$ROOT_DIR/sandbox/php-basics/01-procedural.php"
php "$ROOT_DIR/sandbox/php-basics/03-oop.php"

section "Проверки Symfony"
(
    cd "$BIZFLOW_DIR"
    php bin/console about
    php bin/console lint:yaml config
    php bin/console lint:twig templates
    php bin/console lint:container
    php bin/console debug:router > "$ROOT_DIR/docs/lab03-routes.txt"
    printf '[OK] Актуальный вывод маршрутов сохранён в docs/lab03-routes.txt.\n'
)

section "Функциональные тесты"
(
    cd "$BIZFLOW_DIR"
    composer test
)

section "HTTP smoke tests"
command -v curl >/dev/null 2>&1 || fail "curl не найден в PATH."
HTTP_PORT="${BIZFLOW_VERIFY_PORT:-18031}"
BASE_URL="http://127.0.0.1:${HTTP_PORT}"
HTTP_TMP="$(mktemp -d)"
SERVER_PID=""
cleanup_http_server() {
    if [[ -n "$SERVER_PID" ]]; then
        kill "$SERVER_PID" >/dev/null 2>&1 || true
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    rm -rf "$HTTP_TMP"
}
trap cleanup_http_server EXIT

if curl -sS --max-time 1 "$BASE_URL/health" >/dev/null 2>&1; then
    fail "Порт $HTTP_PORT уже занят. Остановите процесс или задайте BIZFLOW_VERIFY_PORT с другим портом."
fi
(
    cd "$BIZFLOW_DIR"
    exec php -S "127.0.0.1:${HTTP_PORT}" -t public public/index.php
) >"$HTTP_TMP/server.log" 2>&1 &
SERVER_PID=$!

SERVER_READY=0
for _ in {1..20}; do
    if curl -sS --max-time 1 "$BASE_URL/health" >/dev/null 2>&1; then
        SERVER_READY=1
        break
    fi
    sleep 1
done
if [[ "$SERVER_READY" != "1" ]]; then
    cat "$HTTP_TMP/server.log" >&2
    fail "Встроенный PHP-сервер не запустился на $BASE_URL."
fi

http_expect() {
    local method="$1" path="$2" expected="$3" actual
    actual="$(curl -sS --max-time 10 -o "$HTTP_TMP/response-body" -w '%{http_code}' -X "$method" "$BASE_URL$path")"
    if [[ "$actual" != "$expected" ]]; then
        printf '[FAIL] %s %s: ожидался HTTP %s, получен %s\n' "$method" "$path" "$expected" "$actual" >&2
        cat "$HTTP_TMP/response-body" >&2 || true
        cat "$HTTP_TMP/server.log" >&2 || true
        return 1
    fi
    printf '[OK] %s %s -> HTTP %s\n' "$method" "$path" "$actual"
}

http_expect GET / 200
http_expect GET /health 200
grep -q '"status":"ok"' "$HTTP_TMP/response-body" || fail "Ответ /health не содержит status=ok."
http_expect GET /dashboard 200
http_expect GET /customers 200
http_expect GET /customers/1 200
http_expect GET /customers/0 404
http_expect GET /orders 200
http_expect GET /orders/1 200
http_expect GET '/request-info?source=smoke' 200
http_expect GET /support-info 200
http_expect GET /about 200
http_expect GET /demo/customer-form 200
http_expect GET /unknown-url 404
http_expect POST /health 405
cleanup_http_server
SERVER_PID=""
trap - EXIT

section "Проверка diff"
(
    cd "$ROOT_DIR"
    git diff --check
)

printf '\n[УСПЕХ] Автоматические проверки, функциональные тесты и HTTP smoke tests ЛР-03 завершены.\n'
printf 'Следующий шаг: проверить HTTP-страницы в браузере/curl, затем просмотреть git status и только потом создавать commit/tag lab-03.\n'
