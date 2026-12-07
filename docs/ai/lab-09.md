# Лабораторная работа 09 — JavaScript основы, загрузка изображений и Flysystem

**Проект:** PHP Web Course / BizFlow.  
**Статус записи:** все проверки выполнены (автотесты, ручные curl-запросы, проверка песочницы в браузере).

## Часть 1. Минимальные основы JavaScript

Создан отдельный практикум `sandbox/js-basics/`:

- `index.html` — структура страницы с file input, preview, кнопками и областями статуса;
- `app.js` — события `change`, `click`, `load`, `error`; лимит 5 000 000 байт; список разрешённых MIME; временный URL `URL.createObjectURL()` и освобождение через `URL.revokeObjectURL()`; вывод через `textContent`; асинхронный `fetch()` JSON;
- `products.json` — локальный статический JSON с тремя товарами.

Три самостоятельных изменения из задания также внесены в пример: добавлен третий товар, изменено сообщение об успешной загрузке и после события `load` показываются фактические размеры изображения.

Запуск из корня репозитория:

```bash
php -S 127.0.0.1:8082 -t sandbox/js-basics
```

Открыть `http://127.0.0.1:8082/index.html`. Нельзя открывать через `file://`, потому что упражнение проверяет HTTP-запрос к JSON. Этот PHP-сервер — только учебная песочница и не загружает файлы в Symfony.

## Часть 2. Серверное хранение

Реализация встроена в существующий BizFlow. Добавлены `Media` Entity и `MediaRepository`, `MediaType`, `MediaStorage`, `MediaVoter` и `MediaController`. Файлы физически сохраняются через Flysystem в `bizflow/var/storage/media`, не в `public/`. Оригинальные пользовательские имена хранятся только как display metadata; физические ключи генерируются криптографически случайно.

Поля `Media`: `storageKey`, `thumbnailStorageKey`, `originalName`, `mimeType`, `size`, `checksum` SHA-256, `width`, `height`, `createdAt`, `uploadedBy`, `product`. Миграция `Version20261202180000` создаёт только таблицу `app_media` и внешние ключи к существующим `app_users` и `app_products`; старые таблицы не меняет.

Серверная проверка не доверяет имени и заявленному Content-Type: использует `finfo`, `getimagesize`, сравнение MIME, предел 5 000 000 байт и максимум 6000×6000. SVG, текстовые файлы, исполняемые скрипты и содержимое, не декодируемое как JPEG/PNG/WebP, отклоняются. `MediaStorage` создаёт пропорциональную миниатюру до 400×400 через GD. Оригинал и миниатюра получают разные случайные ключи. Если запись файла или flush Doctrine не удались, выполняется очистка уже записанных ключей; при удалении предусмотрено восстановление файлов при ошибке DB transaction.

Загрузка доступна менеджеру через страницу `/products` и endpoint `POST /products/{id}/media`; чтение — `GET /media/{id}`; миниатюра — `GET /media/{id}/thumbnail`; удаление — `DELETE /media/{id}` с авторизацией через `MediaVoter` и CSRF. Для удаления разрешены только пользователи с `ROLE_MANAGER` или `ROLE_ADMIN`.

## Запросы к ИИ

**Запрос ИИ security-focused developer:**

> Ты — security-focused Symfony developer. Спроектируй безопасную загрузку изображений с UploadedFile, Validator, Flysystem, случайным storage key, проверкой MIME, лимитом размера, dimensions, SHA-256, thumbnail, Media entity, удалением физического файла и authorization. Проверь path traversal, double extension, поддельный Content-Type, выполнение загруженного PHP и перезапись файлов. Сначала предложи архитектуру.

**Запрос ИИ adversarial tester:**

> Попытайся сломать загрузку: `../file.jpg`, `../../x.php`, `shell.php.jpg`, `shell.jpg.php`, HTML вместо JPEG, SVG с JavaScript, oversized image, zero-byte file, повторное имя, неверный MIME и удаление чужого файла. Преврати сценарии в автоматизированные тесты там, где это возможно. Не утверждай, что тесты прошли без запуска.

Добавлен функциональный набор `tests/Controller/MediaUploadTest.php`: valid PNG/JPEG/WebP, oversized file, неизвестный MIME, текстовый файл с `.jpg`, traversal/double-extension в original name, удаление, missing Media, запрет роли и имитация ошибки storage. Тесты требуют PHP GD и тестового memory adapter.

## Что требуется от окружения

В `bizflow/composer.json` добавлены `league/flysystem-bundle` и `league/flysystem-memory` (dev), а также требования PHP extensions `gd`, `fileinfo` и `pdo_mysql`. Локальный PHP должен иметь GD с поддержкой WebP. Для загрузки файлов через встроенный сервер установите в PHP `upload_max_filesize` не меньше `6M`, `post_max_size` не меньше `8M` и `memory_limit` с запасом.

Проверить локально:

```bash
php -m | grep -Ei 'gd|fileinfo'
php -r 'var_export(function_exists("imagewebp"));'
php bin/console lint:yaml config
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction
php bin/phpunit tests/Controller/MediaUploadTest.php
```

Перед миграцией основной БД сделайте резервную копию. Миграция в этом ZIP аддитивная: добавляет только `app_media`. Не используйте `schema:drop`, `down -v` или очистку БД.

## Фактические результаты проверки

- PHPUnit: `OK (121 tests, 486 assertions)`.
- YAML: `php bin/console lint:yaml config` — OK (31 файл).
- Doctrine: `doctrine:schema:validate` — OK (mapping + database) в dev и test.
- Миграции: `doctrine:schema:update --dump-sql` — Nothing to update.
- Ручные curl: успешная загрузка PNG (201 Created), чтение и thumbnail (200), превышение размера (422), текст с `.jpg` (422), удаление без CSRF (403).
- Песочница: предпросмотр изображения, проверка > 5 МБ, вывод ошибки при повреждённом файле, получение JSON (3 товара, без дублей при повторном клике).

### Известный грабль: APP_ENV=dev
Если в shell остался `APP_ENV=dev` от curl-сессий, PHPUnit падает с `framework.test is not set to true`. Лечится командой `env -u APP_ENV php bin/phpunit`. Файл `phpunit.dist.xml` (из lab-08) не правится, чтобы не смешивать коммиты.

## Единый формат сдачи и источники (общий раздел для каждой лабораторной)

Сдаётся один Git-репозиторий `php-web-course/`, продолжающий предыдущие лабораторные. Минимальная структура включает `plain-php/`, `bizflow/`, `framework-comparison/`, `deploy/`, `docs/ai/lab-01.md` … `lab-12.md`, `docs/ai/final-review.md`, `docs/security/`, `docs/deployment/`, `docs/framework-choice.md` и корневой `README.md`. Для каждой завершённой лабораторной создаётся соответствующий Git-тег `lab-01` … `lab-12`. Тег ставится только после проверки; незавершённые работы не помечаются готовыми.

Технические решения сверяются с официальной документацией: [PHP](https://www.php.net/docs.php), [Composer](https://getcomposer.org/doc/), [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [Symfony File Uploads](https://symfony.com/doc/7.4/controller/upload_file.html), [Doctrine ORM](https://www.doctrine-project.org/projects/orm.html), [Twig](https://twig.symfony.com/doc/), [PHPUnit](https://docs.phpunit.de/), [Flysystem Bundle](https://github.com/thephpleague/flysystem-bundle) и [Flysystem](https://flysystem.thephpleague.com/docs/).
