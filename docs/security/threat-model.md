# Threat model BizFlow — лабораторная работа №6

Подход: **Asset → Threat → Attack scenario → Mitigation → Verification**. Модель относится к учебной конфигурации BizFlow после ЛР-06. Она фиксирует реализованные меры и оставшиеся эксплуатационные требования.

| Актив | Угроза и сценарий | Защитный механизм | Проверка |
|---|---|---|---|
| Данные клиентов и заявок | **SQL injection.** Пользователь передаёт фрагмент SQL в поиск или фильтр, пытаясь изменить запрос. | Doctrine QueryBuilder/DQL с параметрами; sort whitelist (`name`, `email`); не конкатенировать значения пользователя в DQL. | Integration test с payload `name;DROP TABLE app_customers`; поиск воспринимает строку как значение, схема остаётся доступной. |
| HTML-страницы | **XSS.** Пользователь сохраняет `<script>` в имени/комментарии, затем другой сотрудник открывает карточку. | Twig autoescape; не использовать `|raw`; поля ограничены Validator; HTML-атрибуты не формируются конкатенацией строк. | Customer management test сохраняет script payload и проверяет, что ответ содержит `&lt;script&gt;`, а не исполняемый тег. |
| Изменение данных | **CSRF.** Злоумышленная страница пытается отправить POST для смены статуса или удаления. | Symfony CSRF tokens на регистрационных/CRUD Symfony Forms и явные токены для status/delete/toggle; logout только POST с токеном. | Неверный token даёт 403 или ошибку формы; позитивные tests отправляют валидный токен из формы. |
| Роли и записи | **Broken access control.** Пользователь меняет URL или ID и пробует выполнить административное действие. | `access_control` с порядком от более узких путей к общим; `SalesOrderVoter` проверяет VIEW/EDIT/CHANGE_STATUS/DELETE и владельца заявки; регистрация назначает только ROLE_USER. | `SecurityAccessTest` и `OrderAuthorizationTest`: guest → dashboard, USER → admin, SALES → status/delete, MANAGER → update status/product, ADMIN → user management. |
| Сессионные данные | **Session theft/fixation.** Утечка cookie позволяет повторно использовать сессию; фиксированный идентификатор пытаются навязать перед входом. | HttpOnly, SameSite=Lax, Secure=auto, strict session mode; Symfony Security login lifecycle; production должен использовать HTTPS. В сессию не сериализуется password hash — хранится SHA-256 fingerprint, необходимый для инвалидирования после смены пароля. | Unit test сериализации проверяет отсутствие password hash; manual check cookie flags в DevTools; проверить смену session ID после login на локальном HTTPS/prod стенде. |
| Учётные данные | **Credential leakage.** Пароль/секрет попадает в Git, лог или открытое поле. | Password hasher `auto`; plaintext существует только во время обработки формы; APP_SECRET/DB credentials/demo password в локальном `.env`, `.env` игнорируется Git; seed отключён в prod. | Registration test проверяет, что сохранённое значение не равно plaintext; Git secret scan и просмотр логов; `git check-ignore bizflow/.env`. |
| Файлы на сервере | **Unsafe file access/path traversal.** Внешний ввод `../../` используется как путь к файлу. | В текущей ЛР-06 нет пользовательской загрузки и endpoint чтения произвольных файлов; приложение не принимает произвольный filesystem path. При добавлении загрузок нужны Flysystem, случайные имена и хранение metadata/идентификаторов, а не путей из запроса. | Manual negative test query с `../.env` не должен открывать файл; route inventory подтверждает отсутствие file-download handler. |
| Внутренние детали системы | **Information disclosure.** Клиент получает stack trace, пароли, заголовок Authorization или секреты конфигурации. | В production `APP_DEBUG=0`; credentials не выводятся в HTML/JSON; login errors generic; `/request-info` не показывает Cookie/Authorization; error handling должен логировать детали только серверно. | Проверить production error response, JSON `/request-info`, отсутствия секретов в шаблонах/логах/репозитории. |

## Ролевое разграничение

- `ROLE_USER`: собственный `/profile` и `/dashboard`.
- `ROLE_SALES`: просмотр клиентов, просмотр заявок и создание заявки; редактирование только созданной им новой заявки согласно Voter.
- `ROLE_MANAGER`: наследует SALES/USER, управляет товарами, изменяет статус и скидки, управляет карточками сотрудников.
- `ROLE_ADMIN`: наследует все роли, управляет пользователями и может удалять заявки.

Иерархия: `ROLE_ADMIN > ROLE_MANAGER > ROLE_SALES > ROLE_USER`.

## Эксплуатационные ограничения

Локальные demo accounts предназначены только для разработки. Перед публикацией сменить `BIZFLOW_DEMO_PASSWORD`, `APP_SECRET`, DB credentials; выключить debug; настроить HTTPS; ограничить доступ к MySQL; не использовать seed в production. Учебная модель угроз не заменяет профессиональный аудит и мониторинг.
