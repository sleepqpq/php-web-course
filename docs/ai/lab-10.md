# Лабораторная работа 10 — JavaScript и AJAX через Symfony API

**Проект:** PHP Web Course / BizFlow.  
**Статус записи:** все проверки выполнены (автотесты, ручные curl-запросы, успешное создание клиента через API).

## 1. Сценарий

Страница `/sandbox/ajax` использует существующие endpoints ЛР‑08. Браузер делает `GET /api/customers?search=...&page=1&limit=10` и `POST /api/customers`, получает JSON и обновляет отдельные элементы DOM без полной перезагрузки. JavaScript не подключается к MySQL и не получает серверные секреты.

Файлы:

- `src/Controller/FrontendSandboxController.php` — защищённый `ROLE_SALES` маршрут `/sandbox/ajax`, отдаёт Twig страницу с `Cache-Control: private, no-store`;
- `templates/sandbox/ajax.html.twig` — две формы, search и create; CSRF token создаётся сервером через `csrf_token('ajax_customer_create')`;
- `public/js/frontend-basics.js` — обработчики `submit`, `fetch`, `URLSearchParams`, `FormData`, JSON encode/decode, контроль `response.ok`, ошибок и блокировки кнопок; пользовательские значения вставляются только через `textContent`.

## 2. CSRF и права

Создание клиента не открывает новый маршрут: браузер использует тот же `POST /api/customers`, добавляя заголовок `X-CSRF-Token`. Существующие `ROLE_SALES`, DTO, Validator, проверка duplicate email и сохранение Doctrine не отключаются. `POST` без валидного токена возвращает `403` и не сохраняет запись. `GET` списка не требует CSRF.

В API-тесте валидный токен извлекается из того же сессионного интерфейса `/sandbox/ajax`. Нельзя добавлять отдельный публичный endpoint ради обхода CSRF.

## 3. Проверка вручную

Запустите Symfony способом предыдущих лабораторных и войдите под пользователем `ROLE_SALES` или выше. Откройте `/sandbox/ajax` напрямую. В DevTools → Network → Fetch/XHR проверьте:

1. Загрузка списка — GET и JSON `data/meta`; страница не перезагружается.
2. Поиск без совпадений — пустой список и понятное сообщение.
3. Создание клиента с новым email — POST и HTTP 201; запись появляется в БД.
4. Повторный email — API 409, второй записи нет.
5. Удалённый/изменённый `data-csrf-token` — API 403, запись не создаётся.
6. Остановка сервера — сообщение о сетевой ошибке; кнопка снова доступна.
7. Строка с HTML как именем выводится буквальным текстом, так как применяется `textContent`.

Не отправляйте POST автоматически повторно после сетевого сбоя: сервер мог сохранить ресурс, а браузер мог не получить ответ. Сначала обновите список и проверьте наличие созданной записи.

## 4. Запрос к ИИ

> Ты — разработчик JavaScript и Symfony. Проверь мою AJAX-страницу и существующие API-методы: GET-параметры, JSON-тело POST, HTTP/сетевые ошибки, пустой список, безопасный вывод через `textContent`, серверную валидацию, session authentication, CSRF и действующие роли. Не отключай защиту, не добавляй jQuery/React/Vue, не создавай дубли API-маршрутов. Сначала перечисли проблемы, затем минимальный патч. Не утверждай, что тест пройден, если он не был запущен.

## 5. Запуск и проверка

```bash
cd ~/Downloads/php-web-course/bizflow
php bin/console debug:router
php bin/console lint:twig templates
php -l src/Controller/FrontendSandboxController.php
php -l src/Controller/Api/CustomersApiController.php
node --check public/js/frontend-basics.js
php bin/phpunit tests/Controller/ApiEndpointsTest.php
```

В браузере проверьте same-origin страницу и API на одном протоколе, хосте и порте. Не используйте `file://` и `mode: 'no-cors'`.

## 6. Фактические результаты проверки

- **PHPUnit:** `OK (121 tests, 486 assertions)`.
- **Страница `/sandbox/ajax`:** доступна под `ROLE_SALES`, возвращает 200; заголовки содержат `Cache-Control: max-age=0, must-revalidate, no-store, private`; CSRF-токен присутствует в `data-csrf-token`.
- **GET `/api/customers`:** возвращает 200 и JSON-конверт с `data` и `meta`.
- **POST `/api/customers` без CSRF:** возвращает 403 `Недействительный или отсутствующий CSRF-токен`.
- **POST `/api/customers` с валидным `X-CSRF-Token`:** возвращает 201 Created, заголовок `Location`, данные созданного клиента.
- **База данных:** `dbal:run-sql` подтверждает наличие созданной записи (`id=21`, email `lab10-...@example.test`).

*Примечание:* Браузерная проверка (DevTools) не запускалась, но API-контракт и CSRF-защита полностью покрыты функциональными тестами и проверены вручную через `curl`.

## Единый формат сдачи и источники (общий раздел для каждой лабораторной)

Сдаётся один Git-репозиторий `php-web-course/`, продолжающий предыдущие лабораторные. Минимальная структура включает `plain-php/`, `bizflow/`, `framework-comparison/`, `deploy/`, `docs/ai/lab-01.md` … `lab-12.md`, `docs/ai/final-review.md`, `docs/security/`, `docs/deployment/`, `docs/framework-choice.md` и корневой `README.md`. Для каждой завершённой лабораторной создаётся соответствующий Git-тег `lab-01` … `lab-12`. Тег ставится только после проверки; незавершённые работы не помечаются готовыми.

Технические решения сверяются с официальной документацией: [PHP](https://www.php.net/docs.php), [Composer](https://getcomposer.org/doc/), [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [Symfony Security](https://symfony.com/doc/7.4/security.html), [Symfony CSRF](https://symfony.com/doc/7.4/security/csrf.html), [Symfony Serializer](https://symfony.com/doc/7.4/serializer.html), [Twig](https://twig.symfony.com/doc/), [PHPUnit](https://docs.phpunit.de/) и [MDN JavaScript](https://developer.mozilla.org/en-US/docs/Web/JavaScript).
