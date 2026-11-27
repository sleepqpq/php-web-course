# AI log — лабораторная работа 03

## Тема

PHP: основы языка и основы Symfony — проект, маршруты, контроллеры и HTTP. Дополнительно показаны Twig, Symfony Forms и Validator, поскольку они упомянуты в заголовке лабораторной.

## Контекст предыдущих лабораторных

Корневая структура `php-web-course` сохраняется. `plain-php/` содержит реализацию чистого PHP и MySQL через PDO/MySQLi из ЛР-01 и ЛР-02. В ЛР-03 отдельно используется `bizflow/` на Symfony 7.4. Предметная область остаётся прежней: сотрудники являются заявителями, `orders` — заявками в техническую поддержку.

Symfony-приложение использует `DemoDataProvider` с демонстрационными данными. Это не заменяет и не дублирует PDO/MySQLi-репозитории из ЛР-02. Подключение Symfony к MySQL заданием ЛР-03 не требуется.

## Реализованные части

1. `sandbox/php-basics/01-procedural.php` демонстрирует переменные, типы значений, массивы, `if`, `foreach` и типизированную функцию `findCustomerById()` с nullable-результатом.
2. `sandbox/php-basics/02-web.php` получает имя из `$_GET`, проверяет тип значения и экранирует вывод через `htmlspecialchars()`.
3. `sandbox/php-basics/03-oop.php` демонстрирует класс `Customer`, constructor property promotion, private-свойства, getters, static-счётчик, интерфейс `CustomerFormatterInterface` и реализацию `CustomerFormatter`.
4. `bizflow/` — отдельное приложение Symfony 7.4 с контроллерами Home, Health, Customer, Order и RequestInfo.
5. Основные маршруты объявлены PHP Attributes: `/`, `/health`, `/dashboard`, `/customers`, `/customers/{id}`, `/orders`, `/orders/{id}`, `/request-info`.
6. Дополнительный YAML-маршрут `/support-info` находится в `config/routes/extra.yaml`; дополнительный PHP-маршрут `/about` — в `config/routes/extra.php`.
7. Для `id` применено требование положительного целого числа. Несуществующие сотрудники и заявки возвращают 404.
8. `/health` возвращает JSON. `/request-info` возвращает метод, путь, query-параметры и только User-Agent; Cookie и Authorization не копируются.
9. `/demo/customer-form` демонстрирует Symfony Forms и Validator (`NotBlank`, `Length`, `Email`). Форма не сохраняет данные в БД и возвращает 422 при ошибочной отправке.
10. Добавлены функциональные тесты страниц, JSON, маршрутов, 404/405, безопасного вывода request-info и формы.

## Зависимости и воспроизводимость

В `bizflow/composer.json` зафиксирована ветка Symfony `7.4.*`, PHP `>=8.2`. Symfony Flex раскрыл наборы `symfony/webapp-pack` и `symfony/test-pack` в конкретные зависимости проекта. Файл `bizflow/composer.lock` создан при установке и должен сохраняться в Git. Каталог `vendor/` не включается в репозиторий.

Для локальной конфигурации добавлен безопасный шаблон `bizflow/.env.example`. Скрипт проверки создаёт `bizflow/.env` только при его отсутствии и заменяет демонстрационный placeholder `APP_SECRET` случайным значением; существующий локальный файл не перезаписывается. Реальный `bizflow/.env` не должен попадать в ZIP или Git. В конфигурации Doctrine остаётся placeholder из стандартного webapp pack; приложение ЛР-03 фактически использует `DemoDataProvider`, не выполняет запросы к базе и не требует миграций.

## Архитектурное решение

Контроллеры отвечают за HTTP-уровень, получение зависимостей, вызов сервиса и выбор ответа/шаблона. `DemoDataProvider` предоставляет демонстрационные сведения о сотрудниках и заявках. Основные маршруты объявлены PHP Attributes; дополнительные маршруты вынесены в YAML и PHP-конфигурацию.

## Установка и проверки

Из корня репозитория:

```bash
bash scripts/verify-lab03.sh
```

Либо вручную из `bizflow/`:

```bash
composer install
composer validate --no-check-publish
composer check-platform-reqs
php bin/console about
php bin/console debug:router
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
composer test
```

Учебные PHP-примеры проверяются из корня:

```bash
php -l sandbox/php-basics/01-procedural.php
php -l sandbox/php-basics/02-web.php
php -l sandbox/php-basics/03-oop.php
php sandbox/php-basics/01-procedural.php
php sandbox/php-basics/03-oop.php
```

## Результаты локальной проверки, переданные пользователем

Среда на момент проверки: PHP 8.5.11, Composer 2.10.3, Symfony FrameworkBundle 7.4.23, PHPUnit 11.5.58.

Успешно выполнены: `composer validate --no-check-publish`, `composer check-platform-reqs`, `php bin/console about`, `debug:router`, `lint:yaml config` (26 файлов), `lint:twig templates` (9 файлов), `lint:container`, PHP syntax checks и запуск двух CLI-примеров PHP Basics.

Первый полный запуск PHPUnit завершился 18 ошибками до выполнения assertions: PHPUnit получил конфликтующие значения `APP_ENV=test` в `<server>` и `APP_ENV=dev` в `<env>`. Дополнительный запуск одного функционального теста с явным `APP_ENV=test` завершился успешно (1 тест, 3 assertions). В `phpunit.dist.xml` обе настройки `APP_ENV` исправлены на `test`; После исправления полный набор завершился успешно: 18 тестов, 52 assertions (PHPUnit 11.5.58). Дополнительно выполнены 14 HTTP smoke tests со всеми ожидаемыми статусами.

## Маршруты

Файл `docs/lab03-routes.txt` содержит фактический вывод `debug:router`, полученный после установки Symfony. Скрипт проверки обновляет его при каждом успешном выполнении команды маршрутизации.

## Дополнительная проверка PHP Basics

После интеграции вручную проверен `02-web.php`: GET-параметр `name=Anna` успешно обработан; ввод `<script>alert(1)</script>` экранирован в HTML. Встроенный сервер остановлен. Итоговый Git status — working tree clean.

## Ограничения

- Страницы сотрудников и заявок используют демонстрационный массив `DemoDataProvider`, а не MySQL.
- Doctrine, Messenger и Mailer пришли из стандартного Symfony webapp pack; их транспортные/БД-функции в ЛР-03 не используются.
- Встроенный PHP-сервер предназначен для локальной разработки.
- Полный набор функциональных тестов требуется повторно подтвердить после применения исправленной конфигурации PHPUnit.

## Git

После всех локальных проверок, обновления документации и просмотра `git status` создать отдельный коммит и тег `lab-03`. Не выполнять повторный `git init` и не заменять теги `lab-01` и `lab-02`.
