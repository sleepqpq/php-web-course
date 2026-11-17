-- Выполняется Docker только при первом создании пустого volume.
USE bizflow;
SET NAMES utf8mb4;

INSERT INTO customers (id, name, email) VALUES
(1, 'Иван Петров', 'ivan.petrov@company.test'),
(2, 'Анна Смирнова', 'anna.smirnova@company.test'),
(3, 'Пётр Иванов', 'petr.ivanov@company.test'),
(4, 'Мария Кузнецова', 'maria.kuznetsova@company.test'),
(5, 'Алексей Соколов', 'alexey.sokolov@company.test'),
(6, 'Елена Попова', 'elena.popova@company.test'),
(7, 'Дмитрий Волков', 'dmitry.volkov@company.test'),
(8, 'Ольга Морозова', 'olga.morozova@company.test'),
(9, 'Сергей Лебедев', 'sergey.lebedev@company.test'),
(10, 'Наталья Новикова', 'natalia.novikova@company.test');

INSERT INTO orders (id, customer_id, status, total_cents) VALUES
(1, 1, 'completed', 10000),
(2, 1, 'completed', 5000),
(3, 2, 'completed', 8000),
(4, 2, 'new', 0),
(5, 3, 'completed', 15000),
(6, 3, 'in_progress', 0),
(7, 4, 'completed', 12000),
(8, 5, 'completed', 3000),
(9, 6, 'completed', 4500),
(10, 6, 'completed', 1500),
(11, 7, 'completed', 7600),
(12, 8, 'new', 0),
(13, 8, 'completed', 2300),
(14, 9, 'completed', 9300),
(15, 9, 'in_progress', 0);

INSERT INTO order_items (order_id, title, quantity, price_cents) VALUES
(1, 'Диагностика рабочего ноутбука', 1, 10000),
(2, 'Настройка корпоративной почты', 1, 5000),
(3, 'Восстановление доступа к учётной записи', 1, 8000),
(4, 'Первичная диагностика', 1, 0),
(5, 'Замена накопителя SSD', 1, 15000),
(6, 'Диагностика сетевого подключения', 1, 0),
(7, 'Настройка рабочего места', 1, 12000),
(8, 'Установка офисного ПО', 1, 3000),
(9, 'Настройка принтера', 1, 4500),
(10, 'Настройка VPN', 1, 1500),
(11, 'Восстановление файлов', 1, 7600),
(12, 'Первичная диагностика', 1, 0),
(13, 'Настройка двухфакторной аутентификации', 1, 2300),
(14, 'Ремонт рабочего монитора', 1, 9300),
(15, 'Проверка локальной сети', 1, 0);
