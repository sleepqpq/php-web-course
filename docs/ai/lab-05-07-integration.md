# Интеграция лабораторных №5–7

Этот документ сопровождает последовательный пакет. Распаковывать этапы необходимо в корень существующего `php-web-course`, строго в порядке `lab-05`, затем `lab-06`, затем `lab-07`. Не создавать новый Git-репозиторий и не распаковывать поверх изменённых локальных файлов без проверки `git status`.

## Перед интеграцией
```bash
cd ~/Downloads/php-web-course
git status
git tag --list
```
На исходном состоянии должны присутствовать теги `lab-01`–`lab-04`, а рабочая директория должна быть чистой. Сделайте резервную копию локального `.env` и дамп БД, если в ней есть пользовательские данные.

## Установить/проверить локальные настройки
Перед Lab05 создайте локальный override `bizflow/.env.local` из `bizflow/.env.example` (если `.env.local` ещё нет). В `DATABASE_URL` вручную укажите те же DB_USER/DB_PASSWORD/DB_NAME и порт MySQL, что используются в корневом `.env`, и замените `APP_SECRET`. Перед выполнением seed-команды на этапе Lab06 добавьте в `.env.local` `BIZFLOW_DEMO_PASSWORD` длиной не менее 10 символов. Не перезаписывайте уже существующий `.env.local`; архив его не содержит.

Для `APP_ENV=test` используется база `bizflow_test` (Doctrine `dbname_suffix: _test`). Создайте её и выдайте локальному пользователю права через root MySQL. При Docker Compose из корня проекта:
```bash
docker compose exec mysql mysql -uroot -p
```
В MySQL-консоли (замените `bizflow` при другом DB_USER):
```sql
CREATE DATABASE IF NOT EXISTS bizflow_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bizflow_test.* TO 'bizflow'@'%';
FLUSH PRIVILEGES;
```
Пароль root берите из корневого `.env`; не публикуйте его и не добавляйте `.env` в Git.

## Этап Lab05 — ORM-сущности и аналитика
Из корня:
```bash
unzip -o ~/Downloads/php-web-course-lab05-07-bundle/lab-05-integration.zip -d .
cd bizflow
composer validate --no-check-publish
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console doctrine:migrations:status
php bin/console app:demo:seed
APP_ENV=test php bin/console doctrine:database:create --if-not-exists
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
php bin/phpunit
```
Убедитесь, что dev seed отчитался о 20 клиентах, 30 товарах, 50 заявках и 100 позициях (при первом запуске); повторный запуск не должен дублировать данные. Команды `APP_ENV=test` отдельно создают/мигрируют/наполняют `bizflow_test`, из которой работает PHPUnit. Старая схема `customers`, `orders`, `order_items` из ЛР-02 не удаляется.

Перед переходом к следующему этапу сохраните checkpoint:
```bash
git add -A
git diff --cached --check
git commit -m "Complete laboratory work 05: Doctrine ORM and repositories"
git tag lab-05
git status
```

## Этап Lab06 — Security и роли
```bash
cd ~/Downloads/php-web-course
unzip -o ~/Downloads/php-web-course-lab05-07-bundle/lab-06-integration.zip -d .
```

Распакуйте `~/Downloads/php-web-course-lab05-07-bundle/lab-06-integration.zip` в корень проекта только после успешного Lab05 commit/tag (команда ниже). Откройте `bizflow/.env.local` и задайте `BIZFLOW_DEMO_PASSWORD` (минимум 10 символов; только локальный пароль). Примените новую миграцию:
```bash
cd bizflow
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console app:demo:seed
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
php bin/phpunit
```
Команды `APP_ENV=test` применяют миграцию к изолированной `bizflow_test` и создают там demo-аккаунты. Пароль задаётся локально через `BIZFLOW_DEMO_PASSWORD`; он не содержится в архиве и не коммитится. Для демонстрационных аккаунтов используй локальный пароль, а не рабочие учётные данные. В production seed запрещён.

Затем зафиксируйте отдельный checkpoint:
```bash
git add -A
git diff --cached --check
git commit -m "Complete laboratory work 06: Symfony Security and authorization"
git tag lab-06
git status
```

## Этап Lab07 — сервисная архитектура
```bash
cd ~/Downloads/php-web-course
unzip -o ~/Downloads/php-web-course-lab05-07-bundle/lab-07-integration.zip -d .
```

Распакуйте `~/Downloads/php-web-course-lab05-07-bundle/lab-07-integration.zip` в корень проекта после Lab06 commit/tag (команда ниже). Примените добавочную миграцию скидки:
```bash
cd bizflow
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
php bin/console debug:container > ../docs/lab07-container.txt
php bin/console debug:container 'App\Service\PricingService' >> ../docs/lab07-container.txt
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=test php bin/console app:demo:seed
php bin/phpunit
```
`docs/lab07-container.txt` заполняется фактическим выводом команд в локальном окружении; в архиве не подставляется вымышленный результат. Миграция `Version20261129140000` добавляет `discount_percent` в `sales_orders`; миграции Lab05 и Lab06 не меняются. Тестовая база также получает эту миграцию перед PHPUnit.

После успешных проверок:
```bash
git add -A
git diff --cached --check
git commit -m "Complete laboratory work 07: services and dependency injection"
git tag lab-07
git status
git tag --list
```

## Безопасность данных
- Не выполнять `docker compose down -v` ради миграций: эта команда удалит Docker volumes.
- Не выполнять `doctrine:database:drop` для основной базы.
- Не запускать schema update с `--force`.
- Не удалять старые `plain-php`-таблицы.
- Проверять `git status` перед каждым checkpoint.
- Если миграция завершилась ошибкой, остановиться и сохранить полный текст ошибки; не удалять вручную таблицы/строки миграций без анализа.


## Примечания к бизнес-правилам ЛР-07

- В задании не указаны проценты для Regular/Volume/VIP. В учебной реализации выбраны 2% / 10% / 15%; при совпадении условий применяется максимальная, а не суммарная скидка. Глобальный предел — `business.max_discount: 30`.
- Расчёты выполняются в целых копейках. `OrderItem.unitPriceCents` хранит цену на момент создания позиции и не меняется при последующем изменении цены товара.
- Выручка в dashboard считается по всем заявкам, кроме `CANCELLED`; статусы `NEW`, `CONFIRMED`, `PAID`, `SHIPPED`, `COMPLETED` включаются в учебную метрику.
- Контроллеры не обращаются к EntityManager напрямую: запись сотрудников выполняет `CustomerManagementService`, каталог — `ProductCatalogService`, учётные записи — `UserAccountService`, жизненный цикл заявки — `OrderService`. Контроллеры обрабатывают HTTP, формы, авторизацию и делегируют операции.
- Перед первым выполнением `app:demo:seed` после Lab06/07 обязательно задайте локальный `BIZFLOW_DEMO_PASSWORD` в `bizflow/.env.local`; пароль в ZIP и Git не хранится.

## Изоляция схемы

`doctrine.dbal.schema_filter` настроен на `app_` и `sales_`. Это принципиально: в общей MySQL-базе остаются legacy-таблицы `customers`, `orders`, `order_items` проекта `plain-php`. Команды Doctrine SchemaTool не должны считать эти таблицы частью ORM-модели. Миграции используют отдельное соединение `migrations` без `schema_filter` и стандартную таблицу `doctrine_migration_versions`; это не позволяет фильтру скрыть metadata от Doctrine Migrations.
