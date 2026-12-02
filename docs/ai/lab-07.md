# AI Log — Лабораторная работа VII: Сервисы, Dependency Injection и рефакторинг

## 1. Архитекторский анализ `src/Controller` (Software Architect)
* **Бизнес-логика и переходы статусов:** в `OrderController` ранее находились правила переходов статусов (`$transitions`), проверка возможности редактирования заявки и удаление позиций/заказа. Это перенесено в enum `App\Enum\OrderStatus` и сервис `App\Service\OrderService`.
* **Расчёты и политики скидок:** расчёт скидок и итоговых сумм вынесен в `App\Service\PricingService` с набором реализаций `App\Service\DiscountPolicyInterface` (`RegularDiscountPolicy`, `VolumeDiscountPolicy`, `VipCustomerDiscountPolicy`) и жёстким ограничением `business.max_discount = 30` из `config/services.yaml`.
* **Генерация номеров и агрегация метрик:** генерация номера заказа вынесена в `App\Service\OrderNumberGenerator`, а сбор статистики дашборда и нормализация периода — в `App\Service\DashboardService`.
* **Прямое использование `EntityManagerInterface` и дублирование:** вызовы `persist`/`remove`/`flush` и расчёт выручки/среднего чека перенесены из контроллеров в сервисы, чтобы контроллеры лишь принимали HTTP-запрос, делегировали работу сервисам и возвращали HTTP-ответ без создания God Service.

## 2. Ревью графа зависимостей сервисов (AI Reviewer)
* **Циклические зависимости:** отсутствуют (`OrderService` зависит от `EntityManagerInterface`, `OrderNumberGenerator`, `PricingService`; `PricingService` зависит от итерируемого набора `DiscountPolicyInterface` и скалярного лимита `%business.max_discount%`).
* **Service Locator / скрытые зависимости / `new` внутри контроллеров:** в контроллерах не используется контейнер как service locator и не вызывается `new PricingService(...)`; все зависимости внедряются через конструктор.
* **Явная настройка:** в `config/services.yaml` задан параметр `business.max_discount: 30` и явно сконфигурирован `App\Service\PricingService` (`$policies: !tagged_iterator app.discount_policy`, `$maxDiscountPercent: '%business.max_discount%'`), а остальные сервисы собираются через `autowire: true`.
