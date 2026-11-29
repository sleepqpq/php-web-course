# AI-журнал — лабораторная работа № 4

**Тема:** HTML, CSS, Twig, формы Symfony и валидация.

**Базовая версия проекта:** Git-тег `lab-03`, коммит `9dbf196dbbbc5ced2891e86adc5e8a28ddb18c8c`.

**Назначение:** продолжить единый PHP Web Course, не пересоздавая `plain-php/` и Symfony-приложение `bizflow/`.

## 1. Требования преподавателя

ЛР-04 разделена на три практические части:

1. HTML-песочница с навигацией, таблицей и GET-формой; понимание `action`, `method`, `name`, `id` и передачи query-параметров.
2. CSS-песочница без CSS-фреймворков; адаптивная компоновка и подключение общей таблицы стилей к Symfony.
3. Интерфейс BizFlow на Twig: наследование шаблонов, partials, не менее пяти фильтров, Symfony Form, Validator, CSRF, создание/редактирование сотрудников, flash-сообщения, redirect, фильтрация и сортировка с whitelist, функциональные и негативные тесты.

В задании в пункте 1.7 сказано добавить результаты практической работы в `docs/ai/lab-01.md`, однако общие правила курса требуют отдельный журнал для каждой лабораторной. Поэтому материалы ЛР-04 записаны в `docs/ai/lab-04.md`; журнал ЛР-01 не переписывался.

## 2. Архитектурные решения

### 2.1. HTML и CSS sandbox

Создан `sandbox/frontend/`, который расположен рядом с `plain-php/` и `bizflow/`. Это статическая учебная страница. Её GET-форма отправляет `qty`, `price`, `discount` обратно на `index.html`; сама песочница не рассчитывает стоимость.

В `sandbox/frontend/styles.css` используются семантические HTML-классы, Flexbox, Grid, `box-sizing`, состояния hover/focus и media query для узкого экрана. CSS-фреймворки и JavaScript не добавлялись.

### 2.2. Применение HTML к plain-php

Существующий `plain-php/src/Controller/QuoteController.php` дополнен HTML-формой и выводом результата расчёта через существующий `QuoteCalculator`. Форма отправляет GET-запрос на `/quote` с именами `qty`, `price`, `discount`.

Важное согласование единиц: `Money::fromDecimal()` принимает цену в рублях с точностью до двух знаков, а внутри хранит целые копейки. Поэтому поле основного приложения подписано «Цена за единицу, руб.». Статический пример `sandbox/frontend/index.html` показывает цену в копейках, как указано в учебном примере задания. Эти два интерфейса не смешивают контракты.

Входные значения и текстовые ячейки результата экранируются через `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Для страницы расчёта создан `plain-php/public/css/quote.css`.

### 2.3. Twig layout и partials

`bizflow/templates/base.html.twig` содержит блоки:

- `title` — заголовок вкладки браузера;
- `stylesheets` — подключение общей таблицы стилей;
- `body` — содержимое конкретной страницы;
- `javascripts` — место для скриптов страницы.

`partials/_navigation.html.twig` содержит меню «Главная», «Клиенты», «Заказы», «Товары», «Панель управления». `partials/_flash_messages.html.twig` выводит временные уведомления. Формы создания и редактирования используют общий partial `customer/_form.html.twig`.

Все используемые страницы продолжают наследовать `base.html.twig` через `{% extends %}`. В шаблонах применяются `{% include %}`, `{% for %}`, `{% if %}` и фильтры Twig: `lower`, `default`, `replace`, `length`, `number_format`, `title`. `|raw` не используется.

Для пункта меню «Товары» добавлена страница `/products`. В контексте предметной области курса она показывает демонстрационные работы/услуги, встречающиеся в `OrderItem`; это не отдельная таблица товаров и не новая база данных.

### 2.4. Модель формы и валидация

`CustomerInput` — DTO, а не Doctrine Entity. Он содержит поля `name`, `email`, `phone`, `company`, `comment` и атрибуты Symfony Validator:

- `name`: `NotBlank`, `Length(max: 255)`;
- `email`: `NotBlank`, `Email`, `Length(max: 255)`;
- `phone`: `Length(max: 32)`;
- `company`: `Length(max: 255)`;
- `comment`: `Length(max: 1000)`.

`CustomerType` описывает поля, подписи, HTML-атрибуты и кнопку отправки. В настройках формы явно оставлена CSRF-защита с token ID `customer_form`. Серверная валидация выполняется через Symfony Validator; browser-side атрибуты `required` и `maxlength` являются только дополнительной подсказкой.

### 2.5. Демонстрационное хранение

В ЛР-03 страницы Symfony использовали `DemoDataProvider`, возвращающий демонстрационные данные. Для выполнения сценариев создания и изменения без подключения Symfony к MySQL добавлен `CustomerSessionRepository`. Он загружает начальный демонстрационный список и хранит новые/изменённые записи в сессии текущего браузера.

Это осознанное ограничение учебной реализации: данные не являются постоянными, не записываются в MySQL и могут исчезнуть после завершения/очистки сессии. Таблицы, PDO/MySQLi-репозитории и транзакции в `plain-php/` не затрагивались.

### 2.6. Фильтрация и сортировка

`GET /customers?search=...` ищет по имени, email, телефону и компании без учёта регистра Unicode.

`GET /customers?sort=name` и `GET /customers?sort=email` сортируют только по разрешённым полям. Значения параметра `sort`, не входящие в whitelist, приводятся к `name`; пользовательское имя поля не используется напрямую как SQL или динамическое имя свойства репозитория.

## 3. Маршруты ЛР-04

| Метод | URL | Назначение |
|---|---|---|
| GET | `/customers` | Список, поиск и сортировка |
| GET, POST | `/customers/new` | Создание сотрудника |
| GET | `/customers/{id}` | Карточка сотрудника |
| GET, POST | `/customers/{id}/edit` | Редактирование сотрудника |
| GET | `/products` | Работы/услуги из демонстрационных позиций заявок |
| GET | `/dashboard` | Панель управления, теперь новый шаблон `dashboard/index.html.twig` |

Ранее существующие маршруты ЛР-03, включая `/health`, `/request-info`, `/orders`, `/demo/customer-form`, `/about` и `/support-info`, сохранены.

## 4. Созданные файлы

- `sandbox/frontend/index.html`
- `sandbox/frontend/styles.css`
- `sandbox/frontend/README.md`
- `bizflow/public/css/frontend-basics.css`
- `bizflow/src/Model/CustomerInput.php`
- `bizflow/src/Form/CustomerType.php`
- `bizflow/src/Service/CustomerSessionRepository.php`
- `bizflow/src/Controller/ProductController.php`
- `bizflow/templates/partials/_navigation.html.twig`
- `bizflow/templates/partials/_flash_messages.html.twig`
- `bizflow/templates/customer/_form.html.twig`
- `bizflow/templates/customer/new.html.twig`
- `bizflow/templates/customer/edit.html.twig`
- `bizflow/templates/dashboard/index.html.twig`
- `bizflow/templates/product/index.html.twig`
- `bizflow/tests/Controller/CustomerManagementTest.php`
- `plain-php/public/css/quote.css`
- `plain-php/tests/QuoteControllerTest.php`
- `scripts/verify-lab04.sh`
- `docs/ai/lab-04.md`

## 5. Изменённые файлы

- `.gitignore` — исключены `bizflow/vendor/`, `bizflow/var/` и PHPUnit cache.
- `bizflow/composer.json` — обновлено только текстовое описание приложения; новые зависимости не добавлялись.
- `README.md` — описание ЛР-04, запуск и проверка.
- `bizflow/README.md` — новые страницы, хранение и команды.
- `bizflow/src/Controller/CustomerController.php` — поиск, whitelist-сортировка, show/new/edit и сохранение через session repository; старый `/demo/customer-form` сохранён.
- `bizflow/src/Controller/HomeController.php` — `/dashboard` использует новый шаблон и реальное число записей в сессии.
- `bizflow/src/Service/DemoDataProvider.php` — расширены демонстрационные данные контактными полями и добавлен список работ из позиций заявок.
- `bizflow/templates/base.html.twig` — layout с четырьмя блоками, CSS и partials.
- `bizflow/templates/customer/index.html.twig` и `show.html.twig` — обновлён интерфейс.
- `bizflow/templates/order/index.html.twig` — обновлена таблица списка заявок.
- `bizflow/templates/home/index.html.twig` — обновлена главная страница и ссылки.
- `bizflow/templates/home/about.html.twig` — описание теперь отражает продолжение общего проекта после ЛР-03.
- `plain-php/src/Controller/QuoteController.php` — форма `/quote` и вывод фактического расчёта.
- `plain-php/public/index.php` — ссылка на `/quote` с главной страницы.

`composer.lock`, Docker-конфигурация и `.env.example` не менялись. Состав `require`/`require-dev` не менялся: существующих зависимостей Symfony Forms, Validator, Twig и BrowserKit достаточно.

## 6. Тестирование

Добавлены функциональные сценарии:

- открытие списка клиентов;
- поиск без учёта регистра;
- безопасная обработка неизвестного значения `sort`;
- открытие формы создания;
- успешное создание и сохранение записи в сессии;
- пустое имя;
- невалидный email;
- комментарий длинее 1000 символов;
- неверный CSRF token;
- неизвестное поле формы;
- успешное редактирование;
- 404 при редактировании отсутствующего клиента;
- экранирование имени вида `<script>alert(1)</script>`;
- открытие страницы работ/товаров.

Для `plain-php/` добавлены unit-тесты открытия формы расчёта и получения вычисленного результата.

**Фактически выполненные проверки при подготовке архива:** PHP syntax lint для всех PHP-файлов прошёл; оба `composer.json` успешно разобраны как JSON; `bash -n scripts/verify-lab04.sh` прошёл; HTML-файл разобран HTML-парсером; CSS-файлы проверены на сбалансированность блоков; статически проверены ссылки Twig `path()` на объявленные имена маршрутов; в Twig не найден фильтр `|raw`. Изолированный smoke test `QuoteController` подтвердил показ начальной формы и расчёт `10 × 12,50 руб. − 7% = 116,25 ₽`. Отдельный smoke test `CustomerSessionRepository` с тестовой реализацией SessionInterface подтвердил начальную загрузку, создание и изменение записи в сессии.

**Ограничение проверки в среде сборки:** архив исходного состояния не содержал `vendor/`, Composer в среде создания ZIP не был установлен, а сеть для загрузки зависимостей недоступна. Поэтому нельзя достоверно заявить о фактическом запуске PHPUnit и Symfony functional tests либо Symfony lint-команд. Эти проверки выполняются после интеграции на компьютере пользователя через `scripts/verify-lab04.sh`.

## 7. Установка и проверка после интеграции

Из корня `php-web-course/`:

```bash
bash scripts/verify-lab04.sh
```

Скрипт создаёт `bizflow/.env` только при его отсутствии, устанавливает Composer-зависимости при отсутствии `vendor/`, выполняет PHP lint, Twig/YAML lint, проверяет контейнер Symfony, метаданные Validator, маршруты и запускает PHPUnit.

Отдельная HTML/CSS-песочница:

```bash
php -S 127.0.0.1:8081 -t sandbox/frontend
```

Symfony-приложение (после `composer install`, из `bizflow/`):

```bash
php -S 127.0.0.1:8001 -t public public/index.php
```

Plain PHP-приложение запускается по прежней инструкции ЛР-01/02; страница расчёта находится по `/quote`.

## 8. Статус Git и приёмки

На этапе подготовки ZIP используются файлы базового тега `lab-03`. Git-репозиторий, commit и tag `lab-04` внутри архива отсутствуют и не создаются. После интеграции и запуска всех проверок пользователь должен просмотреть `git diff`, запустить тесты, создать commit и только затем тег `lab-04`.

Статус функциональных тестов до запуска `scripts/verify-lab04.sh` на целевой машине: **не подтверждён**.
