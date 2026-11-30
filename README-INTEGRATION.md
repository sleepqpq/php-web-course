# PHP Web Course — пакет лабораторных 05–07

Этот единый архив содержит три последовательных patch ZIP. Сначала распакуйте внешний архив из папки Downloads, чтобы получить каталог с тремя этапами:

```bash
unzip -o ~/Downloads/php-web-course-lab05-07-bundle.zip -d ~/Downloads
```

Затем в корне существующего репозитория `php-web-course` применяйте **только один внутренний архив за раз**, строго в таком порядке:

1. `lab-05-integration.zip` — Doctrine ORM, миграция ORM-схемы, воспроизводимые данные, QueryBuilder, DQL, dashboard и pagination.
2. `lab-06-integration.zip` — регистрация, login/logout, роли, access_control, voter, сессии, CSRF, threat model и authorization tests.
3. `lab-07-integration.zip` — domain/application services, discount policies, enum статусов, dependency injection и тесты переходов статуса.

Полные команды интеграции, миграций, тестовой базы и контрольные точки Git находятся в `docs/ai/lab-05-07-integration.md`, который входит в первый patch ZIP и сохраняется последующими этапами. После каждого этапа нужно запускать проверки, создавать отдельный commit и tag (`lab-05`, `lab-06`, `lab-07`). Не распаковывайте все три патча одновременно.

## Важные ограничения и безопасность

- Пакет подготовлен как статический интеграционный патч. В среде сборки нет Composer, `vendor/` и драйвера PDO MySQL; Doctrine migrations, запуск Symfony Console с подключением к MySQL и PHPUnit **не были выполнены здесь**. Их фактический результат должен быть подтверждён локально на Mac по инструкциям этапов.
- ZIP не содержит `vendor/`, `.git/`, реальных `.env`/`.env.local`, паролей и локальных секретов.
- Для тестов используется отдельная БД `bizflow_test`; основная БД `bizflow` и legacy-таблицы `customers`, `orders`, `order_items` из ЛР-02 сохраняются.
- Перед распаковкой каждого этапа проверьте `git status` и убедитесь, что предыдущий этап закоммичен и помечен тегом.
- Не выполняйте `docker compose down -v`, не удаляйте основную БД и не используйте `doctrine:schema:update --force`.
