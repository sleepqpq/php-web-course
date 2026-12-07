# Лабораторная работа 08 — REST API, FOSRestBundle, сериализация и OpenAPI

**Проект:** PHP Web Course — корпоративная система заявок технической поддержки.  
**Статус записи:** реализовано и проверено на локальном Mac 2026-12-06: зависимости установлены, миграция `Version20261202180000` применена к `bizflow` и `bizflow_test`, `doctrine:schema:validate` — `[OK]` в обеих БД, полный PHPUnit — `OK (120 tests, 466 assertions)`, API-набор — `OK (30 tests, 125 assertions)`, OpenAPI 3.0.3 содержит 7 путей и 12 схем.

## 1. Связь с предыдущими лабораторными

ЛР-08 продолжает существующее Symfony-приложение `bizflow`. В качестве источников данных используются действующие Doctrine-сущности `Customer`, `Product`, `SalesOrder`, `OrderItem`, `User`, репозитории и `OrderService`. Новая API-часть не создаёт параллельную схему `customers/orders/order_items` из ЛР-02: ORM работает с фактическими таблицами `app_customers`, `app_products`, `sales_orders`, `sales_order_items`.

Правила переходов статуса не дублируются в API. Метод `PATCH /api/orders/{id}/status` вызывает существующий `OrderService::changeStatus()` и enum `OrderStatus`, поэтому недопустимые переходы возвращают конфликт `409`.

## 2. Контракт API

| Метод | Endpoint | Входные данные | Успешный ответ | Основные коды |
|---|---|---|---|---|
| GET | `/api/customers` | `page`, `limit`, `search`, `status`, `sort` | `{data, meta}` | 200, 400, 403 |
| GET | `/api/customers/{id}` | ID | объект сотрудника | 200, 403, 404 |
| POST | `/api/customers` | JSON DTO: `name`, `email`, optional `phone`, `company`; CSRF header | созданный объект и `Location` | 201, 400, 403, 409, 415, 422 |
| PATCH | `/api/customers/{id}` | JSON DTO: изменяемые поля; CSRF header | без тела, изменения применены | 204, 400, 403, 404, 409, 415, 422 |
| GET | `/api/orders` | `page`, `limit`, `search`, `status`, `sort` | `{data, meta}` | 200, 400, 403 |
| GET | `/api/orders/{id}` | ID | объект заявки с позициями | 200, 403, 404 |
| POST | `/api/orders` | JSON DTO: `customerId`, `productId`, `quantity`; CSRF header | объект и ID заявки | 201, 400, 403, 404, 415, 422 |
| PATCH | `/api/orders/{id}/status` | JSON DTO: `status`; CSRF header | обновлённая заявка | 200, 400, 403, 404, 409, 415, 422 |
| GET | `/api/products` | `page`, `limit`, `search`, `status`, `sort` | `{data, meta}` | 200, 400, 403 |
| GET | `/api/products/{id}` | ID | объект товара/услуги | 200, 403, 404 |

Для `limit` действует диапазон 1–100, `page` — положительное целое число до 1 000 000, чтобы не допускать переполнения offset. Поля `sort` сопоставляются с белым списком колонок репозитория и не подставляются в DQL произвольно. `status` валидируется как `active/inactive` для сотрудников и товаров и как значение существующего `OrderStatus` для заявок.

Формат списков:

```json
{
  "data": [],
  "meta": { "page": 1, "limit": 20, "total": 0 }
}
```

Формат ошибок:

```json
{
  "type": "about:blank",
  "title": "Ошибка проверки данных",
  "status": 422,
  "detail": "Переданные данные не прошли проверку.",
  "errors": []
}
```

## 3. Архитектура и безопасность

- `src/Controller/Api/AbstractApiController.php` — общий разбор JSON, проверка типов query-параметров, whitelist сортировки, DTO validation, единый формат ошибок и FOSRest view handling.
- `src/Controller/Api/CustomersApiController.php`, `OrdersApiController.php`, `ProductsApiController.php` — REST endpoints.
- `src/DTO/Api/` — отдельные DTO входящих запросов и OpenAPI-схемы. Неизвестные поля отклоняются; JSON не маппится напрямую в Entity.
- Сериализация ограничена группами `customer:read`, `order:read`, `product:read`. Пароли, хеши, сессионные данные и внутренние свойства `User` не открываются API.
- `ApiExceptionSubscriber` возвращает JSON-ошибки для исключений API и не включает stack trace в ответ.
- Мутации защищены CSRF. Для `api_customer_create`, `api_customer_patch_{id}`, `api_order_create`, `api_order_status_{id}` — сессионный CSRF-токен, передаваемый заголовком `X-CSRF-Token`. Для `authenticate`, `logout`, `submit` (перечислены в `config/packages/csrf.yaml` как `stateless_token_ids`) Symfony использует `SameOriginCsrfTokenManager` — проверка идёт по заголовкам `Origin`/`Referer`, без хранения значения в сессии. Существующие роли и `SalesOrderVoter` сохраняются.
- `PATCH /api/customers/{id}` возвращает `204 No Content` без тела; клиенту не нужен обновлённый ресурс, он запрашивается отдельно через `GET /api/customers/{id}`. Это закрывает требование использовать все коды из списка задания: 200, 201, 204, 400, 403, 404, 409, 422 (плюс 401 для анонимных запросов и 415 для неверного Content-Type).
- Symfony Serializer явно включён в `config/packages/framework.yaml` через `framework.serializer.enabled: true`; FOSRestBundle задействован через `View`, `handleView()` и JSON format listener. JSON-форматирование не перехватывает HTML-маршрут Swagger UI. NelmioApiDocBundle публикует OpenAPI и Swagger UI.

## 4. Новые и изменённые компоненты

Добавлены API-контроллеры, DTO и схемы в `bizflow/src/Controller/Api/` и `bizflow/src/DTO/Api/`; добавлены OpenAPI groups к существующим Entity; в репозитории добавлена пагинация и безопасные фильтры для трёх типов ресурсов. Добавлены конфигурации `fos_rest.yaml`, `nelmio_api_doc.yaml`, маршрут Swagger UI и регистрация пакетов.

В рамках ЛР-08 исправлен маппинг Doctrine в `src/Entity/SalesOrder.php`, `src/Entity/User.php`, `src/Entity/Media.php`: вложенные `indexes:`/`uniqueConstraints:` из `#[ORM\Table(...)]` перенесены в отдельные атрибуты `#[ORM\Index(...)]` и `#[ORM\UniqueConstraint(...)]` уровня класса. Имена и колонки индексов сохранены, миграция не требуется. Причина: Doctrine ORM 3.8 игнорирует вложенную форму, что давало ложное расхождение в `doctrine:schema:validate` (`DROP INDEX` / `RENAME INDEX`). После правки — `[OK]` в `bizflow` и `bizflow_test`, `schema:update --dump-sql` — `Nothing to update`.

## 5. Обязательные запросы к ИИ и проверка

**Запрос ИИ API-архитектору:**

> Ты — REST API architect. Проанализируй BizFlow и спроектируй API для customers, products и orders. Соблюдай RESTful URLs, HTTP methods/status codes, pagination, filtering, DTO, validation, serialization groups, единый error format и OpenAPI. Сначала составь контракт endpoint/method/request/response/status; код пока не пиши.

**Запрос ИИ adversarial tester:**

> Ты — adversarial API tester. Проанализируй `/api`. Создай негативные тесты на пустой/сломанный JSON, лишние поля, неправильный Content-Type, неизвестные ID, дубликаты, очень большой limit, отрицательную page, неизвестный enum, запрещённые операции и нарушение последовательности статусов. Запусти только реально доступные тесты и перечисли фактические ошибки; не заявляй о выполнении тестов без запуска.

Добавлены функциональные наборы `tests/Controller/ApiEndpointsTest.php` (24 теста), `tests/Controller/ApiAuthorizationTest.php` (1 тест) и `tests/Controller/ApiAccessAndSortTest.php` (5 тестов) — всего 30 тестов / 125 assertions. Покрыты позитивные сценарии; пагинация и ограничение `limit` до 100; поиск; коды 200/201/204/400/401/403/404/409/415/422; дубль email; CSRF; неверный Content-Type; пустой и сломанный JSON; неизвестные поля; отсутствие роли; недопустимый статусный переход `new → paid`; отрицательная `page`; неизвестное поле сортировки.

## 6. Установка и самопроверка на локальном Mac

Из каталога `bizflow/` после распаковки интеграционного ZIP:

```bash
composer update friendsofsymfony/rest-bundle nelmio/api-doc-bundle --with-all-dependencies
php bin/console cache:clear
php bin/console debug:router
php bin/console debug:config fos_rest
php bin/console debug:config nelmio_api_doc
php bin/phpunit tests/Controller/ApiEndpointsTest.php
php bin/phpunit tests/Controller/ApiAuthorizationTest.php
php bin/phpunit
```

После входа в приложение откройте `/api/doc` и `/api/doc.json`. Для тестов требуется отдельная тестовая БД `bizflow_test` и заранее созданные тестовые учётные записи из уже существующей идемпотентной команды `app:demo:seed`.

## 7. Фактический результат проверки на локальном Mac

Проверки выполнены 2026-12-06 на локальном Mac (`PHP 8.5.11`, `Composer 2.10.3`, Symfony 7.4, Doctrine ORM 3.8.0, PHPUnit 11.5.58):

- `doctrine:schema:validate` — `[OK] The mapping files are correct` и `[OK] The database schema is in sync with the mapping files` в обеих БД (`bizflow`, `bizflow_test`).
- `doctrine:schema:update --dump-sql` — `Nothing to update` в обеих БД.
- `nelmio:apidoc:dump --format=json` — OpenAPI 3.0.3, 7 путей (10 операций), 12 схем, включая обязательные `Customer`, `CreateCustomerRequest`, `SalesOrder`, `CreateOrderRequest`, `ApiError`.
- `APP_ENV=test php bin/phpunit tests/Controller/ApiEndpointsTest.php tests/Controller/ApiAuthorizationTest.php tests/Controller/ApiAccessAndSortTest.php` — `OK (30 tests, 125 assertions)`.
- `APP_ENV=test php bin/phpunit` — `OK (120 tests, 466 assertions)`; регрессий в лабораторных 1–7 нет.
- Миграция `Version20261202180000` применена к dev-БД `bizflow` и к тестовой `bizflow_test`; резервная копия dev-БД сделана заранее.
- Тег `lab-08` и Git-коммит создаются только после согласования diff и подтверждения пользователя.

## 8. Единый формат сдачи и источники (общий раздел для каждой лабораторной)

Сдаётся один Git-репозиторий `php-web-course/`, продолжающий предыдущие лабораторные. Минимальная структура включает `plain-php/`, `bizflow/`, `framework-comparison/`, `deploy/`, `docs/ai/lab-01.md` … `lab-12.md`, `docs/ai/final-review.md`, `docs/security/`, `docs/deployment/`, `docs/framework-choice.md` и корневой `README.md`. Для каждой завершённой лабораторной создаётся соответствующий Git-тег `lab-01` … `lab-12`. Тег ставится только после проверки; незавершённые работы не помечаются готовыми.

Технические решения сверяются с официальной документацией: [PHP](https://www.php.net/docs.php), [Composer](https://getcomposer.org/doc/), [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [Doctrine ORM](https://www.doctrine-project.org/projects/orm.html), [Twig](https://twig.symfony.com/doc/), [PHPUnit](https://docs.phpunit.de/), [FOSRestBundle](https://fosrestbundle.readthedocs.io/en/3.x/), [NelmioApiDocBundle](https://symfony.com/bundles/NelmioApiDocBundle/current/index.html) и [Flysystem](https://flysystem.thephpleague.com/docs/).


---

### Перекрёстная ссылка по требованию ЛР-10
В соответствии с п. 3.10 задания Лабораторной работы 10, запросы к ИИ и фактические результаты проверок AJAX-сценария задокументированы в файле `docs/ai/lab-10.md`.