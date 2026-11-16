<?php

declare(strict_types=1);

namespace App\Repository;

use mysqli;
use Throwable;

final readonly class MysqliOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private mysqli $connection)
    {
    }

    public function createWithItems(int $customerId, string $status, int $totalCents, array $items): int
    {
        $this->connection->begin_transaction();

        try {
            $orderStatement = $this->connection->prepare(
                'INSERT INTO orders (customer_id, status, total_cents) VALUES (?, ?, ?)'
            );
            $orderStatement->bind_param('isi', $customerId, $status, $totalCents);
            $orderStatement->execute();
            $orderId = $this->connection->insert_id;
            $orderStatement->close();

            $itemStatement = $this->connection->prepare(
                'INSERT INTO order_items (order_id, title, quantity, price_cents) VALUES (?, ?, ?, ?)'
            );

            foreach ($items as $item) {
                $title = $item['title'];
                $quantity = $item['quantity'];
                $priceCents = $item['price_cents'];
                $itemStatement->bind_param('isii', $orderId, $title, $quantity, $priceCents);
                $itemStatement->execute();
            }

            $itemStatement->close();
            $this->connection->commit();
            return $orderId;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function findByCustomer(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, customer_id, status, total_cents, created_at
             FROM orders WHERE customer_id = ?
             ORDER BY created_at DESC, id DESC'
        );
        $statement->bind_param('i', $customerId);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }
}
