# AI-журнал — лабораторная работа №6

## Тема
Аутентификация, авторизация, роли, сессии и безопасность.

## Реализация
- Doctrine entity `User` хранит уникальный email, password hash, roles JSON, fullName, active, createdAt.
- `UserPasswordHasherInterface` применяется при регистрации и seed; открытый пароль в entity не хранится.
- Пользователь сериализуется в сессию без password hash: записывается SHA-256 fingerprint hash-значения для выявления смены пароля и инвалидирования старой сессии.
- Symfony Security: provider по email, firewall, login/logout, user checker для disabled пользователей, иерархия ролей и access_control.
- `SalesOrderVoter`: VIEW, EDIT, CHANGE_STATUS, DELETE (и совместимая точка расширения CHANGE_DISCOUNT); проверка владельца заявки для SALES.
- `/profile` выводит данные вошедшего пользователя; `/admin/users` позволяет администратору включать/отключать и удалять аккаунты. Нельзя отключить или удалить самого себя из активной admin-сессии.
- Session хранит только пользовательские предпочтения dashboard периода и order status filter; пароль/credentials в сессию не помещаются.
- CSRF на изменяющих операциях; logout только POST.
- `docs/security/threat-model.md` описывает 8 обязательных угроз и способы проверки.

## Миграция
`Version20261129130000` добавляет `app_users` и nullable `sales_orders.created_by_id` с `ON DELETE SET NULL`. Это additive migration поверх Lab05; existing order/customer/product rows не пересоздаются.

## Demo data
`app:demo:seed` создаёт demo-users четырёх ролей и связывает новые seed orders с sales user. Пароль задаётся локально через `BIZFLOW_DEMO_PASSWORD`, минимум 10 символов; seed отключён в prod. Не использовать предсказуемый пароль на публичном сервере.

## Проверки
Добавлены functional tests access matrix, регистрации с hashing, роли, Voter, сессии и сериализации session user. В статической среде подготовки архива не были доступны Composer, `vendor/` и MySQL PDO; реальные миграции, HTTP functional tests и PHPUnit необходимо выполнить на Mac после создания тестовой БД `bizflow_test`. Не заявлять их пройденными до фактического запуска.

```bash
cd bizflow
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:schema:validate
php bin/console app:demo:seed
php bin/phpunit
```

Сессионная фиксация: в корневой конфигурации `security` задано `session_fixation_strategy: migrate`. После аутентификации Symfony меняет идентификатор сессии, сохраняя её атрибуты.
