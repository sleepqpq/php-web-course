# Production deployment BizFlow (ЛР-11)

Выбран один вариант: **Nginx + PHP-FPM**. `DocumentRoot` указывает только на `bizflow/public/`; выполнять PHP разрешено только для `public/index.php`.

## Перед использованием

1. Подготовьте Linux-хост с поддерживаемой версией PHP и расширениями из `bizflow/composer.json`, Composer 2, Nginx, PHP-FPM, MySQL-клиентом и HTTPS-сертификатом.
2. Разместите рабочую копию в `/var/www/php-web-course/current` (либо измените путь в `nginx/bizflow.conf`).
3. Настройте PHP-FPM socket, TLS certificate paths и `server_name` в Nginx-конфигурации.
4. Передайте `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, `DATABASE_URL`, а также `MYSQL_HOST`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` через менеджер секретов/systemd environment. Не помещайте значения в Git.
5. Установите dev-зависимости в staging/CI checkout и выполните `composer check`; production release должен проходить тот же gate до публикации.

## Команды

Из корня репозитория `composer check` запускается из `bizflow/`. Production deployment скрипт вызывается из любого каталога:

```bash
export APP_ENV=prod APP_DEBUG=0
export APP_SECRET='...'
export DATABASE_URL='mysql://...production-db...'
export DATABASE_URL_TEST='mysql://...separate-test-db...'
export MYSQL_HOST=127.0.0.1 MYSQL_DATABASE=bizflow MYSQL_USER=bizflow MYSQL_PASSWORD='...'
export HEALTH_URL='https://example.com/health'
bash deploy/deploy.sh
```

Скрипт требует чистое Git-дерево, делает fast-forward pull, выполняет pre-deploy gate, сохраняет backup, устанавливает production dependencies с optimized autoloader, применяет миграции, очищает и прогревает cache, затем проверяет `/health`.

**Важно:** `deploy.sh` использует `composer check` как строгий gate. Запускайте его в staging/release checkout, где установлены dev dependencies и настроена отдельная тестовая БД через `DATABASE_URL_TEST`; production `DATABASE_URL` не передаётся тестам. Для настоящего production CI рекомендуется запускать весь gate на CI/staging и деплоить только прошедший immutable release; не устанавливайте dev packages на публичный production сервер.

`backup-database.sh` создаёт gzip SQL backup под `bizflow/var/backups/`; каталог исключён из Git и находится вне `public/`. Backup необходимо дополнительно копировать в отдельное защищённое хранилище.

## Nginx

Скопируйте `nginx/bizflow.conf`, замените примеры путей/сертификатов/socket и проверьте:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

Веб-пользователь должен иметь чтение к release и запись только в `bizflow/var/` и `bizflow/public/uploads/` (если каталог нужен). Не делайте `chmod -R 777`.
