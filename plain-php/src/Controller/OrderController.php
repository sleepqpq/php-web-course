<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Service\OrderService;

final readonly class OrderController
{
    public function __construct(private OrderService $orders)
    {
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Response
    {
        $customerId = $data['customer_id'] ?? null;
        $status = $data['status'] ?? 'new';
        $items = $data['items'] ?? null;

        if (!is_int($customerId) || !is_string($status) || !is_array($items)) {
            throw new \InvalidArgumentException('Ожидаются customer_id, status и массив items в JSON.');
        }

        $id = $this->orders->create($customerId, $status, $items);
        return Response::json([
            'message' => 'Заявка и её позиции созданы в одной транзакции.',
            'data' => ['id' => $id],
        ], 201);
    }
}
