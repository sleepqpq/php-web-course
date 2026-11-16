<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\OrderRepositoryInterface;
use InvalidArgumentException;

final readonly class OrderService
{
    public function __construct(private OrderRepositoryInterface $repository)
    {
    }

    /** @param array<mixed> $items */
    public function create(int $customerId, string $status, array $items): int
    {
        if ($customerId <= 0) {
            throw new InvalidArgumentException('customer_id должен быть положительным целым числом.');
        }

        $allowedStatuses = ['new', 'in_progress', 'completed', 'cancelled'];
        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Недопустимый статус заявки.');
        }

        if ($items === []) {
            throw new InvalidArgumentException('В заявке должна быть хотя бы одна позиция.');
        }

        $normalizedItems = [];
        $totalCents = 0;

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Каждая позиция должна быть объектом с title, quantity и price_cents.');
            }

            $title = $item['title'] ?? null;
            $quantity = $item['quantity'] ?? null;
            $priceCents = $item['price_cents'] ?? null;

            if (!is_string($title) || trim($title) === '' || strlen($title) > 255) {
                throw new InvalidArgumentException('Название позиции должно содержать от 1 до 255 байт.');
            }
            if (!is_int($quantity) || $quantity <= 0) {
                throw new InvalidArgumentException('quantity должен быть целым числом больше нуля.');
            }
            if (!is_int($priceCents) || $priceCents < 0) {
                throw new InvalidArgumentException('price_cents должен быть целым неотрицательным числом.');
            }

            if ($priceCents > intdiv(PHP_INT_MAX - $totalCents, $quantity)) {
                throw new InvalidArgumentException('Сумма заявки слишком велика.');
            }
            $lineTotal = $quantity * $priceCents;
            $totalCents += $lineTotal;
            $normalizedItems[] = [
                'title' => trim($title),
                'quantity' => $quantity,
                'price_cents' => $priceCents,
            ];
        }

        return $this->repository->createWithItems($customerId, $status, $totalCents, $normalizedItems);
    }
}
