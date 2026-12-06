# Интеграция лабораторных работ 08–10 в существующий PHP Web Course

Этот архив — **объединённый патч к текущему репозиторию `php-web-course/`** с тегами `lab-01` … `lab-07`. Он не содержит копию проекта, не содержит `.git`, `vendor` или локальные `.env` и не заменяет Git-историю. Распаковывать нужно в корень существующего репозитория.

## Перед интеграцией

1. Убедитесь, что рабочая папка — тот же проект, где уже есть теги `lab-01` … `lab-07`.
2. Сохраните копию текущей папки или убедитесь, что предыдущая лабораторная зафиксирована. Не удаляйте `.git`.
3. Не удаляйте и не заменяйте существующие `.env`, `.env.local`, `bizflow/.env.local`, `vendor/` и Docker volumes. Их нет в этом архиве намеренно.

## Распаковка

Из терминала macOS:

```bash
cd ~/Downloads/php-web-course
unzip -o ~/Downloads/php-web-course-labs-08-10-integration.zip -d .
git status --short
```

Архив содержит только добавленные и изменённые пути. Несколько файлов существующего Symfony-приложения будут заменены версиями с интеграцией: `README.md`, `bizflow/README.md`, `bizflow/composer.json`, Symfony-конфигурация, сущности/репозитории, `ProductController`, Twig-шаблон каталога и CSS. Новые API, Media, AJAX, тесты и журналы лабораторных добавляются рядом с предыдущими файлами.

`composer.lock` в архив не включён, потому что в среде подготовки Composer отсутствовал и корректно разрешить зависимости было невозможно. После распаковки обязательно выполните `composer update`, чтобы Composer обновил существующий lock-файл, а не пытайтесь сначала запускать `composer install` с устаревшим lock-файлом.

## Установка зависимостей

```bash
cd ~/Downloads/php-web-course/bizflow
php -v
composer --version
php -m | grep -Ei 'gd|fileinfo|pdo_mysql'
php -r 'var_export(function_exists("imagewebp"));'
composer update friendsofsymfony/rest-bundle nelmio/api-doc-bundle league/flysystem-bundle league/flysystem-memory --with-all-dependencies
composer validate --no-check-publish
composer audit
```

Требуются PHP 8.2+, `pdo_mysql`, `fileinfo`, GD; для WebP GD должен предоставлять `imagewebp()`. Для приёма файлов задайте `upload_max_filesize=6M`, `post_max_size=8M` и `memory_limit` не менее 256M. Если Composer сообщает об отсутствующем расширении, сначала включите его в той сборке PHP, которой запускаете Symfony.

## Миграция БД

Сначала проверьте окружение и статус миграций:

```bash
php bin/console about
php bin/console doctrine:migrations:status
```

Перед миграцией основной локальной БД сделайте резервную копию. Новая миграция `Version20261202180000` только создаёт таблицу `app_media`, индексы и внешние ключи к существующим `app_users` и `app_products`.

После резервной копии примените миграцию к dev-базе:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Отдельно примените её к тестовой БД и подготовьте тестовые данные:

```bash
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
```

Seed-команде нужна уже настроенная локальная переменная `BIZFLOW_DEMO_PASSWORD` (не менее 10 символов). Не копируйте значение пароля в журналы или Git.

## Проверки Symfony и тесты

Из каталога `bizflow/`:

```bash
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console debug:router
php bin/console debug:config fos_rest
php bin/console debug:config nelmio_api_doc
php bin/console debug:container serializer
php bin/console debug:container media.storage
php bin/phpunit tests/Controller/ApiEndpointsTest.php
php bin/phpunit tests/Controller/ApiAuthorizationTest.php
php bin/phpunit tests/Controller/MediaUploadTest.php
php bin/phpunit
```

В API-наборе подготовлено более 15 функциональных тестов, отдельно есть проверки авторизации и загрузки файлов. Тесты должны запускаться только на `bizflow_test`, не на основной базе.

После этого можно выполнить единый скрипт из корня репозитория:

```bash
cd ~/Downloads/php-web-course
bash scripts/verify-lab08-10.sh
```

## Ручная проверка в браузере

Symfony запускается на порту `8001`, поскольку существующий Docker-контейнер `plain-php` использует `8000`:

```bash
cd ~/Downloads/php-web-course/bizflow
php -S 127.0.0.1:8001 -t public public/index.php
```

Проверьте:

- `http://127.0.0.1:8001/api/doc` — Swagger UI;
- `http://127.0.0.1:8001/api/doc.json` — OpenAPI JSON;
- `http://127.0.0.1:8001/products` — загрузка изображения товара под `ROLE_MANAGER`;
- `http://127.0.0.1:8001/sandbox/ajax` — получение и создание сотрудника через AJAX под `ROLE_SALES` или выше.

Для отдельной JS-песочницы (без Symfony и без MySQL) в другом окне терминала из корня проекта:

```bash
cd ~/Downloads/php-web-course
php -S 127.0.0.1:8082 -t sandbox/js-basics
```

Откройте `http://127.0.0.1:8082/index.html`. Проверяйте запрос `products.json` через вкладку Network; не используйте `file://`.

## После проверок

Запишите **фактические** результаты в `docs/ai/lab-08.md`, `lab-09.md`, `lab-10.md`. Проверьте `git diff --check`, `git status`, отсутствие секретов. Git-коммиты и теги `lab-08`, `lab-09`, `lab-10` в ZIP не создаются: фиксируйте лабораторные только после успешных локальных тестов и проверки преподавательских критериев.

Не выполняйте ради этих лабораторных `DROP DATABASE`, `doctrine:schema:drop`, `docker compose down -v`, `git reset --hard` или удаление существующих миграций.
