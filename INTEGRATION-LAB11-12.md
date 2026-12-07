# Интеграция лабораторных работ № 11–12

Этот архив — патч к уже существующему `php-web-course/`, в котором применены ЛР-08–ЛР-10. Это не новый проект и не полный архив репозитория.

## 1. До распаковки

1. Закройте запущенный Symfony-сервер, если он работает.
2. Убедитесь, что изменения предыдущих лабораторных сохранены. Не выполняйте `git reset`, `git clean`, `git checkout .` или удаление каталогов.
3. Сделайте резервную копию текущей БД BizFlow и тестовой БД. ЛР-12 добавляет колонку `unit_cost_cents` в позиции заказа.
4. Убедитесь, что вы сначала интегрировали ZIP ЛР-08–ЛР-10. В этом патче предполагаются API, `Media`, Flysystem и OpenAPI из предыдущего патча.

## 2. Распаковка

Из корня существующего репозитория:

```bash
cd ~/Downloads/php-web-course
unzip -o ~/Downloads/php-web-course-labs-11-12-integration.zip -d .
git status --short
```

Архив содержит только новые и изменённые относительно уже интегрированных ЛР-08–ЛР-10 файлы. Он не включает `.git`, `.env`, `.env.local`, `vendor/` и `composer.lock`.

## 3. Composer и PHP extensions

Требуется PHP 8.2 или новее. Для существующей загрузки медиа требуются `fileinfo` и GD; для MySQL — `pdo_mysql`. Для создания WebP-thumbnail GD должен иметь `imagewebp()`.

Проверка:

```bash
php -v
php -m | grep -Ei '^(gd|fileinfo|pdo_mysql)$'
php -r 'var_export(function_exists("imagewebp")); echo PHP_EOL;'
composer --version
```

Так как `composer.lock` намеренно не входит в patch ZIP, после интеграции ЛР-08–ЛР-10 и ЛР-11–ЛР-12 из `bizflow/` обновите lock для пакетов API и Flysystem:

```bash
cd ~/Downloads/php-web-course/bizflow
composer update friendsofsymfony/rest-bundle nelmio/api-doc-bundle league/flysystem-bundle league/flysystem-memory --with-all-dependencies
composer validate --no-check-publish
composer install
```

После успешного разрешения зависимостей добавьте обновлённый `bizflow/composer.lock` в свой Git-коммит. Не помещайте его в передаваемый patch ZIP, но в финальном репозитории lock-файл должен быть зафиксирован.

## 4. Переменные окружения

Существующий `bizflow/.env.local` не перезаписывается архивом. Проверьте локально, что заданы корректные `APP_SECRET`, `DATABASE_URL` и отдельная тестовая БД `DATABASE_URL` для `APP_ENV=test` (обычно `bizflow_test`). Не публикуйте файл и не копируйте реальные пароли в README или AI-журналы.

Для `deploy/pre-deploy-check.sh` дополнительно нужны переменные production-окружения:

- `APP_ENV=prod`;
- `APP_DEBUG=0`;
- `APP_SECRET` — уникальный секрет длиной не менее 32 символов;
- `DATABASE_URL` — production DB;
- `DATABASE_URL_TEST` — отдельная тестовая DB. Проверки никогда не должны подключаться к production DB.

## 5. Миграции и данные

Проверьте статус перед применением:

```bash
cd ~/Downloads/php-web-course/bizflow
php bin/console doctrine:migrations:status
```

Новая миграция ЛР-12 `Version20261203120000` добавляет `unit_cost_cents` в `sales_order_items` и заполняет старые позиции значением текущей себестоимости связанного товара из `app_products.cost_cents`. Старые записи не удаляются. Историческая себестоимость на момент прошлой продажи ранее не сохранялась, поэтому точно восстановить её невозможно; backfill использует доступную текущую себестоимость как начальное приближение. Новые позиции сохраняют себестоимость при создании.

После резервной копии и проверки подключения примените миграции к dev-БД:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Отдельно примените их к тестовой БД:

```bash
APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction
```

Не используйте `doctrine:schema:drop`, `DROP DATABASE`, `doctrine:migrations:rollup` или Docker-команды с удалением volumes. Откат `Version20261203120000` удалит колонку со всеми накопленными snapshots себестоимости; перед таким откатом нужен backup и отдельное согласование.

## 6. Полный автоматический контроль

Из корня репозитория:

```bash
bash scripts/check-project.sh
```

Или из `bizflow/`:

```bash
composer check
```

`composer check` включает Composer validation и audit, Symfony lint YAML/Twig, Doctrine schema validation, PHPUnit и production container lint. `composer audit` требует сетевого доступа. Сценарий использует тестовую БД; проверьте, что `APP_ENV=test` подключается только к `bizflow_test`.

Отдельные проверки по необходимости:

```bash
php bin/console about
php bin/console debug:router
php bin/console doctrine:schema:validate
php bin/phpunit
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup
```

## 7. Ручная проверка ЛР-12

Выполните сценарий из `docs/final-demo.md`. Особое внимание:

- роль `ROLE_MANAGER` открывает `/dashboard` и `/management/discount-simulator`, обычный `ROLE_USER` не открывает их;
- фильтры dashboard 7/30/90 дней и произвольный период действительно ограничивают выборку;
- менеджер видит Revenue, Cost, Gross Profit и Gross Margin; cost не должен утекать в публичные API serialization groups;
- скидка рассчитывается действующими `PricingService` policies; симулятор сравнивает цену без скидки и со скидкой;
- заказ в статусе `new` может получить несколько позиций, а переходы статусов по-прежнему проверяются текущим `OrderService`/voter;
- себестоимость новой позиции фиксируется при добавлении, а изменение цены/себестоимости товара не переписывает старые значения;
- менеджер может создать товар и переключать active/inactive;
- `/health` отвечает 200 при доступной БД и 503 без раскрытия DSN/пароля/stack trace при проблеме соединения.

Известные ограничения текущего MVP описаны в `docs/ai/lab-12.md`: ручной per-order override скидки не добавлен поверх существующих политик; интерфейс позволяет добавлять позиции к новому заказу, но не предоставляет отдельные UI-действия редактирования/удаления уже добавленных позиций; восстановить историческую себестоимость до ЛР-12 точно нельзя.

## 8. Проверка production-развёртывания (ЛР-11)

Nginx-конфигурация находится в `deploy/nginx/bizflow.conf`. Перед установкой замените `example.com`, путь релиза, TLS certificate/key и PHP-FPM socket на значения хоста. `root` должен указывать строго на `bizflow/public/`. Конфигурация разрешает исполнение только `index.php`, блокирует внутренние каталоги, dotfiles и потенциально исполняемые загруженные файлы.

На целевом сервере выполните `sudo nginx -t` до reload. Не копируйте конфигурацию без адаптации сертификатов/путей.

Перед реальным deploy создайте backup БД и задайте `MYSQL_HOST`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` через защищённое хранилище секретов. Backup-скрипт создаёт gzip dump с ограниченными правами доступа:

```bash
MYSQL_HOST=127.0.0.1 MYSQL_DATABASE=bizflow MYSQL_USER=bizflow \
MYSQL_PASSWORD='***' bash deploy/backup-database.sh
```

Не вставляйте реальный пароль в историю терминала; на сервере используйте secret manager / защищённый environment injection.

Сначала выполните pre-deploy gate в staging/release checkout:

```bash
export APP_ENV=prod APP_DEBUG=0
export APP_SECRET='***'
export DATABASE_URL='mysql://...production...'
export DATABASE_URL_TEST='mysql://...separate_test_database...'
bash deploy/pre-deploy-check.sh
```

Только после успешного gate, backup, согласования окна обслуживания и проверки хоста запускайте `bash deploy/deploy.sh`. Скрипт получает fast-forward обновление, блокирует deployment при failing checks, создаёт backup, устанавливает production dependencies с optimized autoloader, выполняет миграции, cache clear/warmup и health check. Путь/remote/branch/health URL должны быть заданы для целевого хоста.

Rollback instructions: `docs/deployment/rollback.md`. Production checklist: `docs/deployment/checklist.md` (40 пунктов).

## 9. Git и сдача

ZIP не создаёт коммитов и тегов. После успешных локальных тестов, ручной проверки, осмотра `git diff` и согласования списка файлов создайте коммиты и теги `lab-11` и `lab-12` по правилам проекта. Не ставьте тег, если `composer check` или один из критериев приёмки не выполнен.

`docs/ai/lab-11.md`, `docs/ai/lab-12.md` и `docs/ai/final-review.md` содержат реализованное, фактически проверенное и оставшиеся ограничения. Обновляйте результаты после запуска локальных проверок; не записывайте непроверенные команды как успешные.
