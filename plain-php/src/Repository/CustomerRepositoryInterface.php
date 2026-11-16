<?php

declare(strict_types=1);

namespace App\Repository;

interface CustomerRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** @return list<array<string, mixed>> */
    public function findAll(): array;

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array;

    public function create(string $name, string $email): int;

    public function update(int $id, string $name, string $email): bool;

    public function delete(int $id): bool;

    /** @return list<array<string, mixed>> */
    public function findOrdersByCustomer(int $customerId): array;

    /** @return array{total_orders:int|string,total_spent_cents:int|string} */
    public function getCustomerOrderStats(int $customerId): array;

    /** @return list<array<string, mixed>> */
    public function findCustomersWithoutOrders(): array;

    /** @return list<array<string, mixed>> */
    public function getTopCustomersByRevenue(int $limit = 5): array;
}
