<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Демонстрационный источник данных для страниц ЛР-03.
 * Это не замена MySQL-репозиториям из plain-php/ лабораторной № 2.
 */
final class DemoDataProvider
{
    /** @var array<int, array{id:int, name:string, email:string, department:string}> */
    private const CUSTOMERS = [
        1 => [
            'id' => 1,
            'name' => 'Иван Петров',
            'email' => 'ivan.petrov@company.test',
            'department' => 'ИТ-отдел',
        ],
        2 => [
            'id' => 2,
            'name' => 'Анна Смирнова',
            'email' => 'anna.smirnova@company.test',
            'department' => 'Бухгалтерия',
        ],
        3 => [
            'id' => 3,
            'name' => 'Сергей Кузнецов',
            'email' => 'sergey.kuznetsov@company.test',
            'department' => 'Отдел продаж',
        ],
    ];

    /** @var array<int, array{id:int, customer_id:int, status:string, title:string, total_cents:int, items:list<array{title:string, quantity:int, price_cents:int}>}> */
    private const ORDERS = [
        1 => [
            'id' => 1,
            'customer_id' => 1,
            'status' => 'new',
            'title' => 'Диагностика ноутбука',
            'total_cents' => 2500,
            'items' => [
                ['title' => 'Первичная диагностика', 'quantity' => 1, 'price_cents' => 2500],
            ],
        ],
        2 => [
            'id' => 2,
            'customer_id' => 2,
            'status' => 'in_progress',
            'title' => 'Настройка корпоративной почты',
            'total_cents' => 1800,
            'items' => [
                ['title' => 'Настройка почтового клиента', 'quantity' => 1, 'price_cents' => 1800],
            ],
        ],
        3 => [
            'id' => 3,
            'customer_id' => 1,
            'status' => 'completed',
            'title' => 'Настройка VPN',
            'total_cents' => 1600,
            'items' => [
                ['title' => 'Настройка VPN-подключения', 'quantity' => 1, 'price_cents' => 1600],
            ],
        ],
        4 => [
            'id' => 4,
            'customer_id' => 3,
            'status' => 'new',
            'title' => 'Подключение сетевого принтера',
            'total_cents' => 3200,
            'items' => [
                ['title' => 'Настройка сетевого принтера', 'quantity' => 1, 'price_cents' => 3200],
            ],
        ],
    ];

    /** @return list<array{id:int, name:string, email:string, department:string}> */
    public function getCustomers(): array
    {
        return array_values(self::CUSTOMERS);
    }

    /** @return array{id:int, name:string, email:string, department:string}|null */
    public function getCustomer(int $id): ?array
    {
        return self::CUSTOMERS[$id] ?? null;
    }

    /** @return list<array{id:int, customer_id:int, status:string, title:string, total_cents:int, items:list<array{title:string, quantity:int, price_cents:int}>}> */
    public function getOrders(): array
    {
        return array_values(self::ORDERS);
    }

    /** @return array{id:int, customer_id:int, status:string, title:string, total_cents:int, items:list<array{title:string, quantity:int, price_cents:int}>}|null */
    public function getOrder(int $id): ?array
    {
        return self::ORDERS[$id] ?? null;
    }

    /** @return list<array{id:int, customer_id:int, status:string, title:string, total_cents:int, items:list<array{title:string, quantity:int, price_cents:int}>}> */
    public function getOrdersForCustomer(int $customerId): array
    {
        return array_values(array_filter(
            self::ORDERS,
            static fn (array $order): bool => $order['customer_id'] === $customerId,
        ));
    }

    /** @return array{id:int, name:string, email:string, department:string}|null */
    public function getCustomerForOrder(int $customerId): ?array
    {
        return $this->getCustomer($customerId);
    }

    /** @return list<array{order:array, customer:array|null}> */
    public function getOrdersWithCustomers(): array
    {
        $result = [];

        foreach ($this->getOrders() as $order) {
            $result[] = [
                'order' => $order,
                'customer' => $this->getCustomerForOrder($order['customer_id']),
            ];
        }

        return $result;
    }

    /** @return array{customer_count:int, order_count:int, active_order_count:int} */
    public function getDashboardStats(): array
    {
        $activeOrderCount = count(array_filter(
            self::ORDERS,
            static fn (array $order): bool => in_array($order['status'], ['new', 'in_progress'], true),
        ));

        return [
            'customer_count' => count(self::CUSTOMERS),
            'order_count' => count(self::ORDERS),
            'active_order_count' => $activeOrderCount,
        ];
    }
}
