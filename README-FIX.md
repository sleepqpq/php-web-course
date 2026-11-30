# Исправление формы CustomerType — ЛР-05

Причина: в Symfony 7.4 пустое значение текстового поля по умолчанию преобразуется в `null`.
Сеттеры `Customer::setName(string)` и `Customer::setEmail(string)` принимают только строки.
При отправке пустого обязательного поля PropertyAccessor выбрасывал TypeError (HTTP 500) до запуска Validator.

Исправление: для полей `name` и `email` явно задано `'empty_data' => ''`. Теперь PropertyAccessor передаёт пустую строку, а `NotBlank` корректно отклоняет её с HTTP 422.

Добавлен функциональный тест, который проверяет пустой email.

## Интеграция

Распаковать архив в корень `php-web-course/`, затем выполнить:

```bash
cd bizflow
php bin/console cache:clear
php bin/phpunit tests/Controller/CustomerManagementTest.php
cd ..
bash scripts/verify-lab05.sh
```

ZIP содержит только два изменённых PHP-файла. Миграции и данные MySQL не меняются.
