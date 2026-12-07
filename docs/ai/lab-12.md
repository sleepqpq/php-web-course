

# Лабораторная работа 12 — Итоговый MVP BizFlow и ИИ-агентный цикл

## Принцип

Сохранена существующая Symfony 7.4 архитектура. Не создавались альтернативные таблицы customers/orders или второй API. Используются текущие `User`, `Customer`, `Product`, `SalesOrder`, `OrderItem`, `Media`, существующие repositories, Security voters, `PricingService`, REST API, OpenAPI и Flysystem.

## Gap analysis до изменений

| Требование | Исходное состояние | Итог патча |
|---|---|---|
| Authentication / users / roles | Реализованы в предыдущих работах | Переиспользованы; role hierarchy сохранена |
| Customer CRUD/search/history | Уже есть | Переиспользованы без дубля |
| Product view/edit/media | Список и edit/upload были | Добавлены create и activation/deactivation |
| Multi-line orders | Можно было создать заказ с одной позицией | Добавлено добавление новых позиций к `new` заказу |
| Order status transitions | Enum и service уже были | Использованы без изменения transition graph |
| Historical sale price | Был снимок unit price | Добавлен unit cost snapshot и backfill migration |
| Discount policy / pricing | `PricingService` с policy discounts был | Использован для расчёта revenue после скидки |
| Profitability | Не хватало исторической себестоимости и расчёта GP/margin | Добавлен `ProfitabilityService` и unit tests |
| Dashboard | Базовая выручка/count/top; только predefined ranges | Добавлены cost, GP, margin, customers new, status counts и custom dates |
| Discount simulator | Отсутствовал | Добавлен `/management/discount-simulator` для ROLE_MANAGER |
| REST API / OpenAPI | Добавлены в ЛР-08 | Переиспользованы; endpoints не дублировались |
| Media / Flysystem / thumbnails | Добавлены в ЛР-09 | Переиспользованы |
| Production deploy / rollback | Был deploy stub | Добавлены Nginx, scripts, checks, rollback and checklist |
| End-to-end demonstration | Не было единого сценария | Добавлен `docs/final-demo.md` |

## Архитектурные изменения

### Pricing и profitability

`OrderItem.unitPriceCents` и новая `unitCostCents` хранят снимки стоимости на момент добавления. `Version20261203120000` добавляет колонку и заполняет старые позиции из `app_products.cost_cents`. `ProfitabilityService` считает Revenue = итог после политики скидки, Cost = сумма quantity × зафиксированная unit cost, Gross Profit = Revenue − Cost, Gross Margin = Gross Profit / Revenue × 100%. При нулевой выручке маржа определяется как 0, деления на ноль нет. Денежные расчёты выполняются в копейках.

### Multi-line order and products

Новые позиции можно добавлять только пока заявка имеет статус `new` и пользователь проходит `SalesOrderVoter::EDIT`. Выбранный товар должен быть активен, количество ограничено 1..1000, форма защищена CSRF. Добавлены создание товара и защищённое CSRF-переключение active/inactive.

### Dashboard and roles

Dashboard переводится на ROLE_MANAGER, поскольку отображает управленческие финансовые показатели. `ROLE_USER` сохраняет профиль и не получает финансовую аналитику. Login default target изменён на профиль; manager может открывать dashboard и discount simulator. Dashboard supports 7d/30d/90d/all/custom, validates date strings and uses period bounds.

### Health and deployment

`GET /health` checks a database query and returns only application/database check states. In error case HTTP 503 without exception details. Production deployment is documented for Nginx + PHP-FPM only.

## Многоагентный цикл — журнал ролей

Роли были применены как независимые review perspectives одним ИИ-помощником, а не как восемь реально запущенных автономных исполнителей:

- **Product Analyst:** сопоставил чек-лист лабораторной с кодовой базой; выделил missing profitability, arbitrary date period, add-item workflow, DB-aware health and deployment.
- **Software Architect:** предложил минимальные additive changes, сохраняя сущности и сервисы проекта.
- **Database Engineer:** проверил модель цен/себестоимости; предложил отдельный additive migration и не запускал схему/БД.
- **Backend Developer:** добавил profitability service, multi-item action, product lifecycle, dashboard ranges and health.
- **QA Engineer:** добавил unit, repository integration and controller functional tests; составил матрицу проверок ниже.
- **Security Engineer:** проверил роли manager, voter, CSRF, Nginx document root, `.env` exposure, uploads вне web root, health error disclosure and secret handling.
- **DevOps Engineer:** подготовил Nginx/PHP-FPM config, pre-deploy gate, DB backup, production composer install, migration/cache/health steps and rollback docs.
- **Code Reviewer:** зафиксировал limitations and identified host-specific/manual checks; no automatic git commit/tag was created.

## Тестовая матрица

| Группа | Автоматическая проверка / test coverage |
|---|---|
| Pricing / discounts | `PricingServiceTest` + `ProfitabilityServiceTest` |
| Profitability | Unit tests: baseline, discount, margins, required volume, impossible compensation, invalid input, decimal parsing |
| Order transition | `OrderStatusTest` |
| Order items | Add item action and entity unitCost snapshot; repository integration tests require applied migration |
| CRUD / products | Existing ProductManagement tests + `FinalMvpFeaturesTest` |
| Customers / history | Existing Customer management and repository tests |
| Authentication / authorization | Existing SecurityAccess, OrderAuthorization, ApiAuthorization tests + new manager-only routes tests |
| API / validation | Existing API functional tests from Lab 08 |
| Uploads | Existing MediaUpload tests from Lab 09 |
| Dashboard | `FinalMvpRepositoryTest`, `FinalMvpFeaturesTest` custom dates and date rejection |
| Health | `FinalMvpFeaturesTest` JSON contract; must also manually simulate DB unavailable for 503 branch |
| Deployment | `pre-deploy-check.sh`, `scripts/check-project.sh`, host `nginx -t`, deployment smoke check |

Expected test method counts in the tree after this patch: 21 unit, 10 integration and 96 controller functional tests. Counts are source-level counts; no PHPUnit execution was possible in the preparation container.

## Known limitations / remaining human decisions

1. Discount rules still come from the existing `PricingService` policies. The simulator compares a planned manual discount, but this patch does not add a per-order editable manual-discount field or override to `SalesOrder`.
2. Order UI supports creating a first line and appending further lines while status is `new`. Existing edit route is still limited to single-line orders; item edit/remove UI was not added.
3. Top-5 customer aggregate currently shows the sum of item prices before discounts; the dashboard labels it accordingly. Financial KPIs use final policy-discounted revenue.
4. `composer check`, Composer audit, Symfony commands, migrations, PHPUnit, real Nginx/PHP-FPM config validation and browser demo were not run in this environment. See `INTEGRATION-LAB11-12.md`.
5. Historical cost backfill uses each product's current `cost_cents` for legacy order items because past cost data did not exist. Future order lines retain the snapshot at creation time.
6. Deployment config contains placeholders for host, certificate, release directory and PHP-FPM socket; must be adapted and smoke-tested by the project owner.

## Commands for local completion

See `INTEGRATION-LAB11-12.md`. In particular: install/update Composer dependencies for Lab 08–10, back up the DB, apply migrations to dev/test DBs, run `composer check`, then perform browser/API/upload/deployment checks. Only after these pass should Git commit and tags `lab-11`, `lab-12` be created.
