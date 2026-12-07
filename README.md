# PHP Web Course — корпоративная система заявок техподдержки

Учебный репозиторий лабораторных работ 1–12. Предметная область: **разработка корпоративной информационной системы получения, учёта и обработки заявок сотрудников для технической поддержки в компании**.

## Что реализовано

- **ЛР-01:** чистый PHP, HTTP, Composer, PSR-4, ООП, Front Controller, расчётный сервис и PHPUnit.
- **ЛР-02:** MySQL, SQL DDL/DML, связи таблиц, PDO, MySQLi, общий интерфейс репозитория, prepared statements, API сотрудников, создание заявок с позициями в транзакции, защита от SQL injection.
- **ЛР-03:** PHP Basics, Symfony 7.4, маршрутизация, контроллеры, HTTP Request/Response, демонстрационные Twig-страницы и functional tests.
- **ЛР-04:** HTML/CSS-песочница, оформление `/quote` в plain PHP, общий Twig layout, Symfony Forms, Validator, CSRF, управление демо-сотрудниками, поиск/сортировка и negative tests.

- **ЛР-05:** Doctrine ORM, четыре связанные сущности, миграции, воспроизводимые demo-данные, DQL/QueryBuilder, аналитический dashboard и пагинация.
- **ЛР-06:** Security, регистрация и вход, хеширование паролей, роли и иерархия, `SalesOrderVoter`, профиль, CSRF и threat model.
Модель из задания `Customer -> Order -> OrderItem` адаптирована к теме проекта, сохраняя требуемые имена таблиц: `customers` — сотрудники-заявители; `orders` — заявки в техподдержку; `order_items` — работы или позиции, относящиеся к заявке. Это учебное соответствие; в дальнейшем модель можно нормализовать и расширять под реальные требования компании.

## Требования

- PHP 8.2+ (проект проверяется на PHP 8.5).
- Composer 2.
- PHP extensions: `pdo`, `pdo_mysql`, `mysqli`, `fileinfo`, `gd` (for image processing in BizFlow); GD must support WebP for WebP thumbnails.
- Docker Desktop с поддержкой `docker compose` для запуска MySQL 8.4.
- VS Code или другой редактор.

Проверка PHP и расширений:

```bash
php -v
composer --version
php -m | grep -Ei 'pdo|pdo_mysql|mysqli'
```

## Запуск ЛР-02 на Mac / в VS Code (рекомендуемый способ через Docker)

Откройте корневую папку `php-web-course` в VS Code. Для запуска через Docker нужен установленный и запущенный Docker Desktop.

### 1. Создать локальный файл настроек

В терминале из корня проекта:

```bash
cp .env.example .env
cp plain-php/.env.example plain-php/.env
```

Откройте оба локальных файла `.env` и замените `replace_with_local_password` и `replace_with_local_root_password` на придуманные локальные пароли. Значение `DB_PASSWORD` в корневом `.env` и `plain-php/.env` должно совпадать для локального запуска PHP. При Docker-запуске реквизиты контейнера PHP поступают из корневого `.env`. Оба локальных файла `.env` исключены из Git; в репозитории остаются только шаблоны `.env.example`.

### 2. Собрать и запустить PHP и MySQL

```bash
docker compose up -d --build
```

Команда собирает PHP 8.5-контейнер с расширениями `pdo_mysql` и `mysqli`, запускает MySQL 8.4, создаёт базу `bizflow`, загружает схему и тестовые данные. При первом старте PHP-контейнер выполняет `composer install` (создаёт `composer.lock` и `vendor/`), после чего запускает PHP-сервер.

Проверить состояние:

```bash
docker compose ps
```

Откройте в браузере http://localhost:8000/ .

MySQL выполняет `schema.sql` и `seed.sql` только при первом создании пустого тома. В seed-данных 10 сотрудников и 15 заявок.

**Важно:** для полного пересоздания учебной базы можно выполнить `docker compose down -v`, а затем `docker compose up -d --build`. Команда `down -v` удаляет данные MySQL и сохранённый том с зависимостями Docker — используйте её только если данные можно потерять.

### 3. Альтернативный запуск локальным PHP

Можно запускать PHP на компьютере, а MySQL оставить в Docker. Для этого PHP должен иметь расширения `pdo_mysql` и `mysqli`.

Сначала запустите только БД из корня:

```bash
docker compose up -d mysql
```

Затем:

```bash
cd plain-php
composer install
php -S localhost:8000 -t public
```

В этом режиме `plain-php/.env` использует `DB_HOST=127.0.0.1` и `DB_PORT=3306`. Если в корневом `.env` задан другой пароль, укажите тот же пароль в `plain-php/.env`. Проверить расширения можно командой `php -m | grep -Ei 'pdo|pdo_mysql|mysqli'`.

## HTTP API и команды демонстрации

Откройте второй терминал VS Code. В нём можно выполнять `curl`, пока первый терминал занят сервером.

### Получить всех сотрудников

```bash
curl -i http://localhost:8000/customers
```

### Получить сотрудника с id = 1

```bash
curl -i http://localhost:8000/customers/1
```

### Найти сотрудника по email

```bash
curl -i "http://localhost:8000/customers/search?email=ivan.petrov%40company.test"
```

### Проверить SQL injection в поиске по email

```bash
curl -i "http://localhost:8000/customers/search?email=%27%20OR%201%3D1%20--"
```

Ожидается `404` с ответом «Сотрудник не найден»: вредоносная строка считается одним значением email и не превращается в условие SQL.

### Добавить сотрудника

```bash
curl -i -X POST http://localhost:8000/customers \
  -H 'Content-Type: application/json' \
  -d '{"name":"Тестовый сотрудник","email":"demo.user@company.test"}'
```

Повторное добавление того же email нарушит UNIQUE-ограничение базы.

### Получить заявки сотрудника

```bash
curl -i http://localhost:8000/customers/1/orders
```

### Получить количество и сумму заявок сотрудника

```bash
curl -i http://localhost:8000/customers/1/stats
```

### Получить сотрудников без заявок

```bash
curl -i http://localhost:8000/reports/customers-without-orders
```

### Получить топ-5 сотрудников по сумме завершённых заявок

```bash
curl -i http://localhost:8000/reports/top-customers
```

### Создать заявку вместе с позициями (одна транзакция)

```bash
curl -i -X POST http://localhost:8000/orders \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"status":"new","items":[{"title":"Диагностика ноутбука","quantity":1,"price_cents":2500},{"title":"Настройка VPN","quantity":2,"price_cents":800}]}'
```

Сумма заявки будет рассчитана сервером: `2500 + 2 × 800 = 4100` центов. Клиент не передаёт `total_cents` — сервер рассчитывает его сам.

## Переключение PDO / MySQLi

Откройте `plain-php/.env` и установите:

```dotenv
DB_DRIVER=pdo
```

Либо:

```dotenv
DB_DRIVER=mysqli
```

Остальные параметры подключения остаются теми же. Реализация репозитория выбирается через `RepositoryFactory`; оба репозитория реализуют один `CustomerRepositoryInterface` и используют подготовленные запросы.

## SQL-часть

SQL-скрипты находятся в `plain-php/database/`:

- `schema.sql` — база, таблицы, уникальный индекс, внешние ключи и индексы;
- `seed.sql` — 10 сотрудников и 15 заявок;
- `queries.sql` — INSERT, SELECT, UPDATE, DELETE, INNER JOIN, LEFT JOIN, GROUP BY, COUNT, SUM и топ-5.

Открыть консоль MySQL внутри контейнера:

```bash
docker compose exec mysql mysql -u bizflow -p bizflow
```

Когда появится запрос пароля, введите значение `DB_PASSWORD` из корневого локального `.env`. Если вы изменили `DB_USER`, используйте его вместо `bizflow`. Затем, например:

```sql
SELECT id, name, email FROM customers;
SELECT * FROM orders WHERE customer_id = 1;
```

## Проверки кода и тесты

При рекомендуемом Docker-запуске команды выполняются из корня проекта:

```bash
docker compose exec app composer validate
docker compose exec app sh -lc "find src tests public -name '*.php' -print0 | xargs -0 -n1 php -l"
docker compose exec app composer test
```

При локальном запуске PHP перейдите в `plain-php/` и выполните те же команды без `docker compose exec app`.

Тесты `DatabaseSecurityAndTransactionTest` подключаются к MySQL и проверяют оба драйвера: строка `' OR 1=1 --` остаётся обычным значением параметра, а не частью SQL-команды; при сбое вставки позиции созданная заявка откатывается. В Docker-образе установлены `pdo_mysql` и `mysqli`. При локальном запуске PHP проверьте наличие обоих расширений.

## Git и теги

Работайте в уже существующем Git-репозитории, чтобы сохранить историю и тег `lab-01`. После проверки ЛР-02 из корня проекта:

```bash
git status
git add .
git commit -m "Complete lab-02: MySQL repositories and transactions"
git tag lab-02
git tag
```

Не запускайте `git init` повторно, если репозиторий уже существует. Перед отправкой преподавателю проверьте, что `plain-php/.env` не попал в `git status` и список тегов содержит `lab-01` и `lab-02`.

## Документация

- `docs/ai/lab-01.md`, `docs/ai/lab-02.md` — журналы лабораторных.
- `docs/security/` — меры безопасности.
- `docs/deployment/` — инструкции по окружению и развёртыванию.
- `docs/framework-choice.md` — обоснование архитектурного выбора.

## Лабораторная работа № 3 — PHP Basics и Symfony 7.4

**ЛР-03:** практикум по основам PHP и отдельное приложение Symfony 7.4. Реализованы маршруты через PHP Attributes, YAML и PHP-конфигурацию, контроллеры, HTTP Request/Response, Twig, JSON, обработка 404/405, демонстрация Symfony Forms и Validator, функциональные тесты.

### Структура ЛР-03

- `sandbox/php-basics/` — три упражнения по основам PHP.
- `bizflow/` — самостоятельное приложение Symfony 7.4.
- `docs/ai/lab-03.md` — журнал лабораторной.
- `docs/lab03-routes.txt` — фактический вывод маршрутизатора после проверки.
- `scripts/verify-lab03.sh` — единый скрипт установки и проверки ЛР-03.

`plain-php/` из ЛР-01 и ЛР-02 остаётся отдельным приложением и не заменяется Symfony. В ЛР-03 используется `DemoDataProvider`; подключения к MySQL нет.

### Первоначальная настройка и проверка

Из корня репозитория запустите:

```bash
bash scripts/verify-lab03.sh
```

Скрипт при необходимости создаст `bizflow/.env` из безопасного шаблона и автоматически заменит только демонстрационный placeholder `APP_SECRET` случайным значением. Существующий локальный `.env` и заданный пользователем секрет не перезаписываются. Затем скрипт установит зависимости через `composer install`, проверит PHP-файлы, конфигурацию Symfony, маршруты и функциональные тесты.

### Ручной запуск Symfony

Из каталога `bizflow/`:

```bash
php -S 127.0.0.1:8001 -t public public/index.php
```

Порт `8001` используется отдельно от приложения ЛР-01/02, работающего на порту `8000`. Форма `/demo/customer-form` демонстрирует Forms и Validator без сохранения данных в MySQL.

## Лабораторная работа № 4 — HTML, CSS, Twig, Symfony Forms и валидация

ЛР-04 продолжает приложение Symfony 7.4 из `bizflow/` и добавляет отдельную HTML/CSS-песочницу в `sandbox/frontend/`.

### Что добавлено

- `sandbox/frontend/index.html` и `sandbox/frontend/styles.css` — семантическая HTML-страница с меню, таблицей и GET-формой расчёта стоимости; отдельный CSS без Bootstrap и других CSS-фреймворков.
- `bizflow/public/css/frontend-basics.css` — общая адаптивная таблица стилей Symfony-приложения.
- Общий Twig layout с блоками `title`, `stylesheets`, `body`, `javascripts`; меню и flash-сообщения вынесены в partials.
- Управление сотрудниками: список, поиск, сортировка по разрешённому whitelist, карточка, создание и редактирование через Symfony Form.
- DTO `CustomerInput` с серверными constraints `NotBlank`, `Email` и `Length`; CSRF-защита включена для формы.
- Функциональные тесты на создание/редактирование, ошибки валидации, CSRF, лишние поля и XSS-экранирование.

### Важная особенность хранения демонстрационных записей

В рамках ЛР-04 Symfony-демо использует `CustomerSessionRepository`: новые и изменённые сотрудники хранятся в сессии конкретного браузера. Это позволяет проверить формы и сценарии POST/redirect без подключения Symfony к MySQL. Данные не являются постоянной базой и могут исчезнуть после удаления сессии. Существующая БД, PDO/MySQLi и репозитории в `plain-php/` не изменяются.

### Запуск HTML/CSS-песочницы

Из корня репозитория:

```bash
php -S 127.0.0.1:8081 -t sandbox/frontend
```

Откройте `http://127.0.0.1:8081/index.html`. Для остановки сервера нажмите `Ctrl+C`.

### Запуск Symfony

Из каталога `bizflow/`:

```bash
composer install
php -S 127.0.0.1:8001 -t public public/index.php
```

Основные новые страницы: `/customers/new`, `/customers/{id}/edit` и `/products`. Поиск сотрудников выполняется через `?search=`, сортировка — через `?sort=name` или `?sort=email`.

### Проверки ЛР-04

Из корня репозитория после установки зависимостей:

```bash
bash scripts/verify-lab04.sh
```

Подробный журнал и ограничения реализации находятся в `docs/ai/lab-04.md`.


## Лабораторная работа № 5 — Doctrine ORM

В Symfony добавлена самостоятельная ORM-модель `Customer`, `Product`, `SalesOrder`, `OrderItem`. Её таблицы имеют префиксы `app_` и `sales_`, поэтому существующая MySQL-схема plain PHP из ЛР-02 не изменяется. Seed-команда `php bin/console app:demo:seed` создаёт 20 сотрудников, 30 товаров, 50 заявок и 100 позиций; репозитории используют QueryBuilder и DQL, dashboard рассчитывается из БД, список заявок имеет пагинацию. Подробности: `docs/ai/lab-05.md`.


## Лабораторная работа № 6 — безопасность и роли

Добавлены User entity, password hashing, регистрация, login/logout, role hierarchy, access_control, `SalesOrderVoter`, профиль и управление пользователями. Сессия запоминает период dashboard и фильтр заявок. Все изменяющие POST-действия используют CSRF. Threat model находится в `docs/security/threat-model.md`. Demo accounts создаются командой `php bin/console app:demo:seed`; пароль задаётся через `BIZFLOW_DEMO_PASSWORD` в локальном `bizflow/.env.local` и не фиксируется в Git.

## Проверки

Из корня репозитория запустите `bash scripts/verify-lab04.sh` для проверок соответствующей лабораторной.

Из корня репозитория запустите `bash scripts/verify-lab05.sh` для проверок соответствующей лабораторной.

Из корня репозитория запустите `bash scripts/verify-lab06.sh` для проверок соответствующей лабораторной.

Пошаговая интеграция, MySQL grants для отдельной тестовой базы и безопасный порядок применения миграций описаны в `docs/ai/lab-05-07-integration.md`. Не выполняйте `docker compose down -v` и не удаляйте старые таблицы.

## Продолжение Symfony-приложения: ЛР-07–ЛР-10

- **ЛР-07:** Dependency Injection, сервисы расчёта скидок, политики скидок и переходы статусов заявки. Фактический результат и тесты описаны в `docs/ai/lab-07.md`.
- **ЛР-08:** REST API для сотрудников, заявок и товаров/услуг: `/api/customers`, `/api/orders`, `/api/products`; DTO, Validator, serialization groups, единый JSON error format, FOSRestBundle и OpenAPI/Swagger UI (`/api/doc`).
- **ЛР-09:** JavaScript-песочница `sandbox/js-basics/`; безопасная загрузка изображений товара через `UploadedFile` и Flysystem, сущность `Media`, SHA-256, thumbnail и авторизация.
- **ЛР-10:** защищённая AJAX-страница `/sandbox/ajax`, получение списка и создание сотрудника через `fetch()` и существующий API, сессионная авторизация и CSRF.

ЛР-08–ЛР-10 подготовлены как интеграция в уже существующий BizFlow. После добавления файлов из интеграционного ZIP обновите Composer lock и выполните миграцию `app_media` по инструкции `docs/deployment/lab08-10-checklist.md`. Установка Composer-пакетов, миграция, PHPUnit и браузерные проверки требуют запуска в локальном окружении.

Для новых возможностей требуются `friendsofsymfony/rest-bundle`, `nelmio/api-doc-bundle`, `league/flysystem-bundle`, dev-зависимость `league/flysystem-memory` и PHP extensions `gd`, `fileinfo`. GD должен поддерживать WebP для обработки файлов WebP.

## Единый формат сдачи проекта

Сдаётся один Git-репозиторий `php-web-course/`, а не набор независимых проектов. Целевая структура включает `plain-php/`, `bizflow/`, `framework-comparison/`, `deploy/`, `docs/ai/lab-01.md` … `lab-12.md`, `docs/ai/final-review.md`, `docs/security/`, `docs/deployment/`, `docs/framework-choice.md` и корневой `README.md`. Для каждой лабораторной тег `lab-01` … `lab-12` создаётся только после фактической проверки и фиксации результата. Коммиты и теги для ЛР-08–ЛР-10 не создаются этим ZIP.

Основные официальные источники: [PHP](https://www.php.net/docs.php), [Composer](https://getcomposer.org/doc/), [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [Doctrine ORM](https://www.doctrine-project.org/projects/orm.html), [Twig](https://twig.symfony.com/doc/), [PHPUnit](https://docs.phpunit.de/), [FOSRestBundle](https://fosrestbundle.readthedocs.io/en/3.x/), [NelmioApiDocBundle](https://symfony.com/bundles/NelmioApiDocBundle/current/index.html), [Flysystem Bundle](https://github.com/thephpleague/flysystem-bundle).

## Лабораторная работа № 11 — Production deployment

Подготовлена конфигурация Nginx + PHP-FPM с `DocumentRoot` на `bizflow/public/`, запретом исполнения PHP кроме front controller, защитой внутренних каталогов, backup-скриптом, pre-deploy gate, production install, миграциями, очисткой/warmup cache и health check. Основные документы: `deploy/README.md`, `deploy/nginx/bizflow.conf`, `deploy/deploy.sh`, `deploy/pre-deploy-check.sh`, `docs/deployment/checklist.md`, `docs/deployment/rollback.md`.

## Лабораторная работа № 12 — Финальный MVP и прибыльность

Итоговый слой продолжает существующие entities, repositories, Security, API, OpenAPI и Flysystem. Добавлены историческая себестоимость позиции заказа, расчёт валовой прибыли/маржи, симулятор `/management/discount-simulator`, добавление нескольких позиций в заказ, создание и активация/деактивация товаров, показатели dashboard за 7/30/90 дней или произвольный период и database-aware `/health`. Роли менеджера ограничивают управленческую аналитику и симулятор. Сценарий защиты находится в `docs/final-demo.md`; gap analysis и ограничения — в `docs/ai/lab-12.md`.

После интеграции патча и Composer setup из `bizflow/` запускайте `composer check`. Скрипт проверяет Composer validation/audit, YAML, Twig, Doctrine schema, PHPUnit и production container. Миграция `Version20261203120000` добавляет `unit_cost_cents` и backfill-ит историческую себестоимость. Перед её применением к рабочей БД сделайте backup. Её `down()` удаляет сохранённые snapshots; не выполняйте rollback миграции без согласованного восстановления.

**Ограничение этого патча:** удалённое развёртывание не выполнялось. Nginx server name, release path, TLS-сертификаты, PHP-FPM socket, права, секреты, DB backup/restore и URL health check нужно адаптировать к конкретному хосту. `composer check`, тесты и миграции должны быть подтверждены в локальном окружении; ZIP не создаёт Git commit/tag.

Официальные источники deployment: [Symfony 7.4 deployment](https://symfony.com/doc/7.4/deployment.html), [Symfony 7.4 web server configuration](https://symfony.com/doc/7.4/setup/web_server_configuration.html), [Composer autoloader optimization](https://getcomposer.org/doc/articles/autoloader-optimization.md), [Composer CLI](https://getcomposer.org/doc/03-cli.md).


## Демонстрационные учётные записи BizFlow

Команда `php bin/console app:demo:seed` создаёт следующие локальные учётные записи (если их ещё нет):

| Email | Роль |
|---|---|
| `admin@bizflow.local` | `ROLE_ADMIN` |
| `manager@bizflow.local` | `ROLE_MANAGER` |
| `sales@bizflow.local` | `ROLE_SALES` |
| `user@bizflow.local` | `ROLE_USER` |

Общий локальный пароль задаётся через `BIZFLOW_DEMO_PASSWORD` в `bizflow/.env.local` (не менее 10 символов). Сам пароль не хранится в репозитории и не включается в README. Seed-команда отключена в `prod`.

## Проверки итогового проекта

После установки Composer-зависимостей, применения миграций к dev- и тестовой БД и настройки `DATABASE_URL_TEST` выполните `composer check` из `bizflow/`. Команда включает `composer validate`, `composer audit`, Symfony YAML/Twig lint, Doctrine schema validation, PHPUnit и lint production container. Отдельно пройдите `docs/final-demo.md` и production checklist `docs/deployment/checklist.md`. Команда не заменяет ручную проверку браузера, Nginx/PHP-FPM, резервного копирования и восстановления.

Известные ограничения финального MVP перечислены в `docs/ai/lab-12.md`: историческая себестоимость старых позиций инициализируется текущей себестоимостью каталога; управляемый вручную override скидки на уровне каждого заказа не добавлен; UI редактирования/удаления отдельных позиций многострочного заказа требует дальнейшего развития.
