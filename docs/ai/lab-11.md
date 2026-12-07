

# Лабораторная работа 11 — Production-развертывание Symfony

## Цель и решение

Для проекта выбран один вариант из задания: **Nginx + PHP-FPM**. Web root установлен на `bizflow/public/`. Конфигурация блокирует прямой доступ к dotfiles, `.env`, composer manifests, `src/`, `config/`, `var/`, `vendor/` и запрещает исполнение PHP кроме `index.php`.

## Добавленные файлы

- `deploy/nginx/bizflow.conf` — HTTPS server block, redirect HTTP→HTTPS, PHP-FPM, `try_files`, запрет прочих PHP и внутренних каталогов.
- `deploy/deploy.sh` — fast-forward получение версии, фиксация предыдущего commit, pre-deploy gate, DB backup, production install, миграции, cache clear/warmup, AssetMapper compile и health smoke test.
- `deploy/pre-deploy-check.sh` — проверка exported `APP_ENV=prod`, `APP_DEBUG=0`, секретов/env, front controller, Git tracked env files и вызов `composer check`.
- `deploy/backup-database.sh` — gzip dump с restrictive permissions и проверкой gzip integrity.
- `scripts/check-project.sh` и Composer script `check` — единый контроль приложения.
- `docs/deployment/checklist.md` — production checklist (более 20 пунктов).
- `docs/deployment/rollback.md` — rollback application release и DB strategy.

## Защита и безопасность

Production Monolog handler пишет JSON в stderr с уровнем `info`. `/health` выполняет `SELECT 1`; при недоступности БД возвращает HTTP 503 и только безопасный status/check result. Stack trace, DSN, пароли и локальные пути в ответ не включаются. Backup размещается в `bizflow/var/backups/`, который находится вне public web root и исключён из Git.

## Deployment workflow

1. Установить production env variables вне Git.
2. В staging/CI checkout с dev dependencies выполнить `composer check`.
3. Перед миграцией создать и проверить backup.
4. Установить production packages: `composer install --no-dev --optimize-autoloader`.
5. Запустить миграции в prod.
6. Выполнить `APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear` и `cache:warmup`.
7. Скомпилировать AssetMapper assets и проверить `/health`.

## Фактические проверки в среде подготовки

Проверены PHP syntax для 101 PHP-файла (`src/`, `migrations/`, `tests/`), shell syntax (`bash -n` для deployment/check scripts), JSON формат `composer.json`, YAML parsing для 31 файла конфигурации и `git diff --check`. Конфигурация Nginx прошла `nginx -t` после временной подстановки тестовых TLS-сертификатов, тестового web root и PHP-FPM socket; настоящие host paths/cert/socket не проверялись. Не выполнялись `composer validate`, `composer audit`, Symfony lint, Doctrine, PHPUnit, миграции, подключение PHP-FPM и реальный HTTP/health check: в среде подготовки отсутствуют Composer/vendor и MySQL/PDO MySQL. Эти проверки оставлены для локального/staging окружения.

## Ограничения/действия на хосте

Нужно заменить `example.com`, release path, TLS certificate paths и PHP-FPM socket в `deploy/nginx/bizflow.conf`; настроить secret store и `MYSQL_*`; проверить permissions, backup restore и TLS на реальном хосте. `deploy.sh` использует строгий `composer check` и требует dev dependencies в release/staging checkout; не следует устанавливать dev packages на публичный production host без CI/staging gate.

## Источники

- Symfony 7.4 Deployment: https://symfony.com/doc/7.4/deployment.html
- Symfony 7.4 Web Server Configuration: https://symfony.com/doc/7.4/setup/web_server_configuration.html
- Composer autoloader optimization: https://getcomposer.org/doc/articles/autoloader-optimization.md
- Composer CLI: https://getcomposer.org/doc/03-cli.md
