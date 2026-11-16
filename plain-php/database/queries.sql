USE bizflow;

-- 1. Все сотрудники-заявители.
SELECT id, name, email, created_at
FROM customers
ORDER BY id;

-- 2. Поиск сотрудника по email (в приложении значение передаётся параметром).
SELECT id, name, email, created_at
FROM customers
WHERE email = 'ivan.petrov@company.test';

-- 3. Последние пять заявок.
SELECT id, customer_id, status, total_cents, created_at
FROM orders
ORDER BY created_at DESC, id DESC
LIMIT 5;

-- 4. Список заявок вместе с именами сотрудников (INNER JOIN).
SELECT o.id AS order_id, c.name AS employee_name, c.email,
       o.status, o.total_cents, o.created_at
FROM orders o
INNER JOIN customers c ON c.id = o.customer_id
ORDER BY o.id;

-- 5. Все сотрудники, в том числе без заявок (LEFT JOIN).
SELECT c.id, c.name, o.id AS order_id
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id
ORDER BY c.id, o.id;

-- 6. Сотрудники, у которых ещё нет заявок.
SELECT c.id, c.name, c.email
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id
WHERE o.id IS NULL;

-- 7. Количество заявок и общая сумма по каждому сотруднику.
SELECT c.id, c.name,
       COUNT(o.id) AS total_orders,
       COALESCE(SUM(o.total_cents), 0) AS total_spent_cents
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id
GROUP BY c.id, c.name
ORDER BY total_spent_cents DESC;

-- 8. Пять сотрудников с максимальной суммой завершённых заявок.
SELECT c.id, c.name,
       COUNT(o.id) AS completed_orders,
       COALESCE(SUM(o.total_cents), 0) AS total_spent_cents
FROM customers c
INNER JOIN orders o ON o.customer_id = c.id
WHERE o.status = 'completed'
GROUP BY c.id, c.name
ORDER BY total_spent_cents DESC
LIMIT 5;

-- 9. Пример UPDATE. Условие WHERE обязательно.
UPDATE customers SET name = 'Иван Петров (обновлено)' WHERE id = 1;

-- 10. Пример DELETE. Удаление тестового клиента удалит его заявки каскадно.
-- Выполнять только при необходимости:
-- DELETE FROM customers WHERE id = 10;
