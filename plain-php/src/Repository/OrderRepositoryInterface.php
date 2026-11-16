<?php

declare(strict_types=1);

namespace App\Repository;

interface OrderRepositoryInterface
{
    /**
     * Создаёт заявку и все её позиции в одной транзакции.
     * @param list<array{title:string,quantity:int,price_cents:int}> $items
     */
    public function createWithItems(int $customerId, string $status, int $totalCents, array $items): int;

    /** @return list<array<string, mixed>> */
    public function findByCustomer(int $customerId): array;
}
