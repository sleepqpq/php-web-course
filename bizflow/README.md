# BizFlow — Symfony 7.4 (лабораторные работы № 3–4)

Это отдельное Symfony-приложение в составе учебного репозитория `php-web-course`. Оно продолжает предметную область предыдущих лабораторных: `customers` — сотрудники-заявители, `orders` — заявки в техподдержку, позиции заявки — работы или услуги.

Каталог `plain-php/` из ЛР-01 и ЛР-02 остаётся отдельным приложением и не заменяется. В ЛР-03 начальные страницы Symfony используют `DemoDataProvider`; в ЛР-04 управление сотрудниками использует `CustomerSessionRepository` для демонстрационного хранения в сессии. Подключение Symfony к MySQL/PDO/MySQLi этими лабораторными не требуется и не реализовано.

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
cp .env.example .env
```

Команду `cp` выполняйте только при отсутствии собственного `bizflow/.env`: не перезаписывайте уже настроенный локальный файл. При запуске `bash scripts/verify-lab03.sh` демонстрационный placeholder `APP_SECRET` автоматически заменяется случайным значением. Файл `.env` исключён из Git.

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

`CustomerInput` — DTO с атрибутами Symfony Validator: имя и email обязательны; email проверяется форматом; телефон, название компании и комментарий ограничены по длине. Комментарий ограничен 1000 символами. Symfony Form включает CSRF-токен. После успешного POST выполняется redirect, а одноразовое flash-сообщение отображается общим шаблоном.

### Демонстрационное хранение

`CustomerSessionRepository` хранит созданные и изменённые записи в сессии браузера. Это временное учебное хранилище, не Doctrine Entity и не MySQL. Оно не заменяет и не меняет MySQL-репозитории из `plain-php/`. Для промышленного хранения потребуется отдельный слой репозитория и подключение к БД в одной из следующих лабораторных.

### Проверки

Из корня репозитория:

```bash
bash scripts/verify-lab04.sh
```

Скрипт выполняет PHP lint, Symfony lint для Twig/YAML, проверку контейнера и функциональные тесты.
