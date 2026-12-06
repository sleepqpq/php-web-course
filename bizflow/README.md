# BizFlow — Symfony 7.4 (лабораторные работы № 3–6)

Это отдельное Symfony-приложение в составе учебного репозитория `php-web-course`. Оно продолжает предметную область предыдущих лабораторных: `customers` — сотрудники-заявители, `orders` — заявки в техподдержку, позиции заявки — работы или услуги.

Каталог `plain-php/` из ЛР-01 и ЛР-02 остаётся отдельным приложением и не заменяется. В ЛР-03/04 Symfony сначала использовал демонстрационный провайдер и хранение форм в сессии. Начиная с ЛР-05 Symfony подключается к MySQL через `DATABASE_URL` и использует Doctrine ORM; legacy-таблицы plain PHP сохраняются отдельно и не меняются.

## Версии и зависимости

- Symfony FrameworkBundle `7.4.*` (в текущем `composer.lock` — `v7.4.23`);
- PHP `>=8.2`;
- Composer 2;
- Twig, Symfony Forms и Validator;
- PHPUnit 11 и Symfony BrowserKit для функциональных тестов.

Пакеты `symfony/webapp-pack` и `symfony/test-pack` являются наборами зависимостей. Symfony Flex раскрывает такие наборы в конкретные пакеты, поэтому после установки в `composer.json` перечислены реальные компоненты (FrameworkBundle, Twig, Form, Validator, BrowserKit, PHPUnit и другие), а не сами метапакеты.

`composer.lock` хранится в репозитории и фиксирует проверенные версии зависимостей. Каталог `vendor/` не хранится в Git и создаётся командой `composer install`.

## Первоначальная настройка

Из корня репозитория:

```bash
cd bizflow
cp .env.example .env.local
```

Команду `cp` выполняйте только при отсутствии собственного `bizflow/.env.local`: не перезаписывайте уже настроенный локальный файл. При запуске `bash scripts/verify-lab03.sh` демонстрационный placeholder `APP_SECRET` автоматически заменяется случайным значением. Файл `.env.local` исключён из Git; если ранее был создан локальный `.env`, не удаляйте его — задайте приоритетные подключения и пароли в `.env.local`.

Затем установите зависимости:

```bash
composer install
```

## Проверки

Из корня репозитория можно выполнить единый набор проверок:

```bash
bash scripts/verify-lab03.sh
```

Либо отдельно из `bizflow/`:

```bash
composer validate --no-check-publish
composer check-platform-reqs
php bin/console about
php bin/console debug:router
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
composer test
```

В `phpunit.dist.xml` обе настройки `APP_ENV` установлены в `test`. Это важно: если оставить `APP_ENV=dev` в секции `<env>`, PHPUnit может загрузить dev-конфигурацию, в которой отключён функциональный тестовый клиент.

## Запуск локального сервера

Из каталога `bizflow/`:

```bash
php -S 127.0.0.1:8001 -t public public/index.php
```

Порт `8001` отделён от приложения ЛР-01/02 на порту `8000`.

## Маршруты

| Метод | URL | Назначение |
|---|---|---|
| GET | `/` | Главная страница |
| GET | `/health` | JSON о состоянии приложения |
| GET | `/dashboard` | Панель со статистикой |
| GET | `/customers` | Список сотрудников |
| GET | `/customers/{id}` | Карточка сотрудника; `id` — положительное целое число |
| GET | `/orders` | Список заявок |
| GET | `/orders/{id}` | Карточка заявки; `id` — положительное целое число |
| GET | `/request-info` | Безопасная информация о HTTP-запросе |
| GET | `/support-info` | Дополнительный маршрут из YAML |
| GET | `/about` | Дополнительный маршрут из PHP-конфигурации |
| GET, POST | `/demo/customer-form` | Демонстрация Symfony Forms и Validator; без сохранения в БД |

Основные маршруты объявлены PHP Attributes. Дополнительный YAML-маршрут находится в `config/routes/extra.yaml`, PHP-маршрут — в `config/routes/extra.php`.

`/request-info` возвращает метод, путь, query-параметры и `User-Agent`. Заголовки `Cookie` и `Authorization` не копируются в JSON-ответ.

## Сохранение актуального списка маршрутов

После успешной установки зависимостей выполните из каталога `bizflow/`:

```bash
php bin/console debug:router > ../docs/lab03-routes.txt
```

Команда сохраняет фактический вывод текущей конфигурации маршрутизатора, включая служебные маршруты dev-окружения.

## Форма и валидация

`/demo/customer-form` демонстрирует Symfony Forms и Validator. Поля имени и email проверяются ограничениями `NotBlank`, `Length` и `Email`. Для некорректных данных возвращается HTTP 422. Данные не сохраняются в MySQL и не изменяют демонстрационный набор данных.

## Лабораторная работа № 4 — HTML, CSS, Twig и Symfony Forms

В ЛР-04 интерфейс BizFlow переведён на общий Twig layout `templates/base.html.twig`. В нём определены блоки `title`, `stylesheets`, `body`, `javascripts`; навигация и flash-сообщения подключаются через `templates/partials/`. Стили находятся в `public/css/frontend-basics.css` и подключаются один раз по URL `/css/frontend-basics.css`.

### Управление сотрудниками

| Метод | URL | Назначение |
|---|---|---|
| GET | `/customers` | Список, поиск `?search=`, сортировка `?sort=name` или `?sort=email` |
| GET, POST | `/customers/new` | Создание сотрудника через `CustomerType` |
| GET | `/customers/{id}` | Карточка сотрудника |
| GET, POST | `/customers/{id}/edit` | Редактирование сотрудника через `CustomerType` |
| GET | `/products` | Демонстрационные работы из позиций заявок |

Для сортировки разрешены только поля `name` и `email`; прочие значения заменяются на безопасный вариант `name`. Поиск выполняется по имени, email, телефону и компании.

В ЛР-04 форма работала с `CustomerInput` и учебным хранилищем сессии. Начиная с ЛР-05 основная форма `CustomerType` привязана непосредственно к Doctrine-сущности `Customer`; ограничения `NotBlank`, `Email`, `Length` и уникальность email заданы на сущности и проверяются сервером. `CustomerInput` и `CustomerSessionRepository` сохранены как учебные артефакты предыдущей лабораторной, но не используются в основном CRUD после перехода на Doctrine.

### Проверки

Из корня репозитория:

```bash
bash scripts/verify-lab04.sh
```

Скрипт выполняет PHP lint, Symfony lint для Twig/YAML, проверку контейнера и функциональные тесты.


## Лабораторная работа № 5 — Doctrine ORM

С Symfony подключена MySQL через `DATABASE_URL`. ORM использует отдельные таблицы `app_customers`, `app_products`, `sales_orders`, `sales_order_items`; таблицы legacy-приложения `plain-php` не меняются. Первая миграция создаёт четыре таблицы. Запуск миграции и seed см. в `docs/ai/lab-05-07-integration.md`.

Репозитории: `CustomerRepository` (DQL-рейтинг выручки), `ProductRepository` (QueryBuilder рейтинга продаж), `SalesOrderRepository` (фильтры, JOIN, pagination и выборки dashboard). Seed-команда идемпотентна и создаёт 20 сотрудников, 30 товаров, 50 заявок, 100 позиций.

### Переменная DATABASE_URL

Скопируйте `.env.example` в `.env` только если `.env` ещё не существует. Укажите реквизиты того же MySQL 8.4, что используется корневым Docker Compose. Не перезаписывайте секреты существующего файла.

### Проверка ЛР-05

Из корня репозитория: `bash scripts/verify-lab05.sh`. Для тестов создаётся отдельная база `bizflow_test`; инструкция выдачи прав MySQL находится в `docs/ai/lab-05-07-integration.md`.


## Лабораторная работа № 6 — аутентификация и авторизация

Symfony Security использует Doctrine `User`, user provider по email, password hasher `auto`, роли и иерархию `ROLE_ADMIN > ROLE_MANAGER > ROLE_SALES > ROLE_USER`. Доступ к URL ограничен `security.yaml`; операции над `SalesOrder` дополнительно проверяются `SalesOrderVoter`. Регистрация создаёт только `ROLE_USER`, администратор управляет активностью и удалением пользователей. `/profile` показывает текущий профиль.

Маршруты: `/register`, `/login`, `POST /logout`, `/profile`, `/admin/users`. Для создания/редактирования заказа используется авторизованный сотрудник; связи автора сохраняются в `sales_orders.created_by_id` с `ON DELETE SET NULL`, чтобы история заказа оставалась после удаления пользователя.

Перед запуском `app:demo:seed` задайте `BIZFLOW_DEMO_PASSWORD` в локальном `bizflow/.env.local` (не менее 10 символов). Seed отключён в production. Документ угроз: `docs/security/threat-model.md`.

## Изоляция Doctrine-схемы (ЛР-05)

Doctrine DBAL настроен с двумя соединениями к одной MySQL-базе. `default` используется ORM/SchemaTool и имеет `schema_filter` на префиксы `app_` и `sales_`, поэтому legacy-таблицы `customers`, `orders`, `order_items` из `plain-php` не попадают в ORM schema diff. `migrations` не имеет фильтра и используется Doctrine Migrations со стандартной таблицей `doctrine_migration_versions`; таким образом metadata migrations остаётся видимой командам миграции. Миграции создают только Symfony-таблицы и не изменяют legacy-схему.


## Лабораторные 08–10: REST API, Media и AJAX

### REST API

Реализованы endpoints:

```text
GET    /api/customers
GET    /api/customers/{id}
POST   /api/customers
PATCH  /api/customers/{id}
GET    /api/orders
GET    /api/orders/{id}
POST   /api/orders
PATCH  /api/orders/{id}/status
GET    /api/products
GET    /api/products/{id}
```

Списки возвращают `{ "data": [], "meta": { "page": 1, "limit": 20, "total": 0 } }`. Разрешённый `limit` — 1–100. Для запросов изменения используется CSRF header `X-CSRF-Token`; для создания клиента ID токена `ajax_customer_create`. API использует DTO и Validator, не десериализует JSON напрямую в Doctrine Entity. Сериализация ограничена группами `customer:read`, `order:read`, `product:read`.

Swagger UI: `/api/doc`; OpenAPI JSON: `/api/doc.json`.

### Медиафайлы

`Media` хранит метаданные; оригинал и thumbnail лежат вне `public/` в `var/storage/media`, через сервис Flysystem `media.storage`. Разрешены JPEG/PNG/WebP, до 5 000 000 байт и 6000×6000 пикселей. Имя на диске создаётся случайно; исходное имя хранится только как metadata. Для создания пропорционального thumbnail до 400×400 необходимо PHP GD с поддержкой WebP.

Routes:

```text
POST   /products/{id}/media
GET    /media/{id}
GET    /media/{id}/thumbnail
DELETE /media/{id}
```

Загрузка доступна менеджеру. Удаление проверяет права пользователя через `MediaVoter` и CSRF `media_delete_{id}`. Для тестов настроен Flysystem memory adapter.

### AJAX

Страница `/sandbox/ajax` загружает список через GET `/api/customers` и создаёт сотрудника через POST `/api/customers`. Сессионная cookie передаётся через `credentials: 'same-origin'`, CSRF-токен — в `X-CSRF-Token`. Для вывода значений применяется `textContent`.

### Установка новых зависимостей

В каталоге `bizflow/` выполните:

```bash
composer update friendsofsymfony/rest-bundle nelmio/api-doc-bundle league/flysystem-bundle league/flysystem-memory --with-all-dependencies
composer validate --no-check-publish
```

Проверить наличие расширений PHP:

```bash
php -m | grep -Ei 'gd|fileinfo|pdo_mysql'
php -r 'var_export(function_exists("imagewebp"));'
```

Добавлена новая аддитивная миграция `Version20261202180000`, создающая только `app_media`. Перед применением к основной БД сделайте резервную копию:

```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction
```

После установки зависимостей выполнить:

```bash
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console debug:router
php bin/console debug:config fos_rest
php bin/console debug:config nelmio_api_doc
php bin/console debug:container media.storage
php bin/phpunit
```

Не выполнять `doctrine:schema:drop`, `DROP DATABASE` или `docker compose down -v` ради установки этих лабораторных. Полный список ручных проверок — `../docs/deployment/lab08-10-checklist.md`.
