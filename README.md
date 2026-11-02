# Лабораторная работа 1 — PHP, HTTP, Composer и ООП

Тема предметной области: **корпоративная система получения, учёта и обработки заявок сотрудников в техническую поддержку**.

В этой первой лабораторной создаётся небольшой самостоятельный PHP-сервис без фреймворка. Маршрут `/quote` оставлен как учебный пример расчёта, а главная страница и `/about` связывают проект с предметной областью техподдержки. На следующих лабораторных этот каркас можно развивать в систему заявок.

## Требования

- PHP 8.2 или новее (рекомендуется PHP 8.4+)
- Composer 2
- Терминал VS Code

Проверить установку:

```bash
php -v
composer --version
```

## Запуск в VS Code

1. Распакуйте архив.
2. Откройте в VS Code папку `php-web-course` (именно корневую папку).
3. Откройте Terminal → New Terminal.
4. Перейдите в каталог приложения и установите зависимости:

```bash
cd plain-php
composer install
```

5. Запустите встроенный сервер:

```bash
php -S localhost:8000 -t public
```

6. Откройте в браузере:
   - http://localhost:8000/
   - http://localhost:8000/health
   - http://localhost:8000/about
   - http://localhost:8000/quote?qty=10&price=1250&discount=7

Остановить сервер: `Ctrl + C`.

Если порт 8000 занят, используйте другой, например:

```bash
php -S localhost:8080 -t public
```

## Проверка тестов

В другом терминале, находясь в `plain-php/`:

```bash
composer test
```

Либо напрямую:

```bash
vendor/bin/phpunit
```

## Проверка HTTP-ответов через curl

```bash
curl -i http://localhost:8000/health
curl -i "http://localhost:8000/quote?qty=10&price=1250&discount=7"
curl -i "http://localhost:8000/quote?qty=-1&price=1250&discount=7"
curl -i http://localhost:8000/unknown
```

Ожидаемые статусы: корректные запросы — `200`, неверные параметры — `400`, неизвестный маршрут — `404`.

## Структура

```text
php-web-course/
├── plain-php/
│   ├── composer.json
│   ├── public/index.php
│   ├── src/
│   │   ├── Controller/
│   │   ├── Domain/
│   │   ├── Http/
│   │   └── Service/
│   └── tests/
├── bizflow/
├── framework-comparison/
├── deploy/
└── docs/
    ├── ai/lab-01.md
    ├── security/
    ├── deployment/
    └── framework-choice.md
```

Папки `bizflow`, `framework-comparison` и `deploy` пока являются заготовками для следующих лабораторных.

## Как устроено приложение

`public/index.php` — единая точка входа (front controller). Она создаёт объект запроса, определяет маршрут, вызывает контроллер и отправляет HTTP-ответ.

`Request` получает метод, путь и query-параметры. `Response` хранит статус, заголовки и тело ответа. `QuoteController` отвечает за HTTP-уровень и HTML-представление. `QuoteCalculator` содержит бизнес-правила и не зависит от HTTP. `Money` хранит сумму целым количеством копеек.

## Git-тег

После проверки можно создать обязательный тег:

```bash
git init
git add .
git commit -m "Complete lab-01: plain PHP application"
git tag lab-01
```

Тег создаётся локально в Git-репозитории; сам ZIP не может создать тег в вашем Git автоматически.
