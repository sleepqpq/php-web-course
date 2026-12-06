# Локальная интеграция и проверка лабораторных 08–10

Этот документ относится к существующему проекту `php-web-course`. Команды выполняются последовательно. Не запускайте разрушительные команды для базы данных или Docker volumes.

## 1. Composer и расширения PHP

Из каталога `bizflow/` убедитесь, что доступны PHP 8.2+, Composer 2, `pdo_mysql`, `fileinfo` и GD. Для WebP проверьте `function_exists('imagewebp')`.

```bash
php -v
composer --version
php -m | grep -Ei 'pdo_mysql|fileinfo|gd'
php -r 'var_export(function_exists("imagewebp"));'
```

Установите зависимости, которые добавлены в `composer.json`:

```bash
composer update friendsofsymfony/rest-bundle nelmio/api-doc-bundle league/flysystem-bundle league/flysystem-memory --with-all-dependencies
composer validate --no-check-publish
```

Для файла загрузки настройте PHP: `upload_max_filesize=6M`, `post_max_size=8M`, `memory_limit=256M` или больше в зависимости от окружения. GD должен быть собран с поддержкой WebP для приёма WebP и создания его миниатюр.

## 2. Миграции

Сначала проверьте статус:

```bash
php bin/console doctrine:migrations:status
```

Сделайте резервную копию используемой базы. Новая миграция `Version20261202180000` добавляет `app_media` и её индексы/внешние ключи, не очищая существующие записи. После резервной копии примените миграцию к нужному dev окружению:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Для тестовой базы отдельно:

```bash
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
```

Не используйте `doctrine:schema:drop`, `DROP DATABASE`, `docker compose down -v` или очистку данных.

## 3. Проверка конфигурации и тесты

```bash
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console debug:router
php bin/console debug:config fos_rest
php bin/console debug:config nelmio_api_doc
php bin/console debug:container media.storage
php bin/phpunit
```

Swagger UI: `/api/doc`; OpenAPI JSON: `/api/doc.json`. AJAX страница: `/sandbox/ajax`. Изображения доступны менеджеру для загрузки со страницы `/products`.

## 4. Результаты, которые записать после запуска

В `docs/ai/lab-08.md`, `lab-09.md`, `lab-10.md` занесите реальные версии PHP/Symfony/Composer, точный вывод PHPUnit, migration status, фактическое наличие маршрутов и скриншоты Swagger/браузера. Не копируйте в AI log ожидаемый результат вместо результата команды.
