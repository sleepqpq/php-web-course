# AI-журнал — лабораторная работа №5

## Тема
Doctrine ORM, сущности, связи, миграции и запросы.

## Анализ требований и архитектура
Лабораторная добавляет в приложение Symfony самостоятельную ORM-модель сотрудников, каталога работ и заявок. Существующие таблицы `plain-php` из ЛР-02 (`customers`, `orders`, `order_items`) не изменяются. Для Symfony используются таблицы `app_customers`, `app_products`, `sales_orders`, `sales_order_items`.

Модель связей:
- `Customer` 1:N `SalesOrder`;
- `SalesOrder` 1:N `OrderItem`;
- `Product` 1:N `OrderItem`.

Владеющие стороны — `SalesOrder.customer`, `OrderItem.salesOrder` и `OrderItem.product` (ManyToOne). Обратные коллекции не управляют внешними ключами. Удаление связанных записей не каскадируется; внешние ключи используют RESTRICT. `OrderItem.unitPriceCents` — снимок цены в момент оформления, поэтому изменение текущей цены продукта не переписывает историю заявки.

## Реализованные компоненты
- Четыре Doctrine Entity и репозитории.
- Уникальные ограничения email и SKU, индексы для активных записей, клиента, статуса, даты и внешних ключей.
- Миграция `Version20261129120000` создаёт только четыре ORM-таблицы с префиксами; старые SQL-таблицы не затрагиваются.
- `LoadDemoDataCommand` создаёт воспроизводимые 20 клиентов, 30 товаров, 50 заявок и 100 позиций; повторный запуск не дублирует данные. Команда отключена в production.
- `CustomerRepository::findTopByRevenue()` использует DQL.
- `ProductRepository::findTopSellingProducts()` и методы заявок используют QueryBuilder.
- Страница `/dashboard` выводит основные показатели и два рейтинга.
- `/customers/{id}` показывает связанные заявки; список заявок разбит на страницы.
- Репозитории и контроллеры отделены от Twig; SQL/DQL не находится в шаблонах.

## Проверки и их статус
Добавлены integration tests для репозиториев и пагинации, а также сохранены functional tests предыдущих работ. Все проверки выполнены в локальном окружении (PHP 8.5.11, Symfony 7.4.23, MySQL 8.4.13, PHPUnit 11.5.58):
- `composer validate --no-check-publish` — успешно;
- PHP lint, `lint:yaml`, `lint:twig`, `lint:container` — без ошибок;
- `doctrine:schema:validate` и `doctrine:migrations:status` (`Version20261129120000`) — актуальны;
- `app:demo:seed` — идемпотентно поддерживает 20 клиентов, 30 товаров, 50 заявок и 100 позиций;
- `CustomerManagementTest` очищает созданные тестом записи сотрудников в `tearDown()`, не накапливая записи при повторных запусках.

Полная проверка из корня репозитория:
```bash
bash scripts/verify-lab05.sh
```

Для PHPUnit используется отдельная база `bizflow_test` (`APP_ENV=test` в `config/packages/doctrine.yaml`). Подробности находятся в `docs/ai/lab-05-07-integration.md`.

## Ограничения
Данные Symfony ORM хранятся отдельно от legacy plain-PHP схемы. Существующие endpoints plain-PHP и исторические лабораторные не переписываются.

### Изоляция legacy-таблиц

В `doctrine.yaml` настроены два DBAL-соединения к одной базе. Соединение `default` применяется ORM/SchemaTool и использует `schema_filter` `/^(app_|sales_)/`, чтобы legacy-таблицы `customers`, `orders`, `order_items` из `plain-php` не попадали в ORM schema diff. Соединение `migrations` не фильтрует схему и используется Doctrine Migrations со стандартной таблицей `doctrine_migration_versions`, поэтому команды миграций продолжают видеть metadata.
