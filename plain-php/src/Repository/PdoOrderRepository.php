<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final readonly class PdoOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private PDO $connection)
    {
    }

    public function createWithItems(int $customerId, string $status, int $totalCents, array $items): int
    {
        $this->connection->beginTransaction();

        try {
            $orderStatement = $this->connection->prepare(
                'INSERT INTO orders (customer_id, status, total_cents)
                 VALUES (:customer_id, :status, :total_cents)'
            );
            $orderStatement->execute([
                'customer_id' => $customerId,
                'status' => $status,
                'total_cents' => $totalCents,
            ]);
            $orderId = (int) $this->connection->lastInsertId();

            $itemStatement = $this->connection->prepare(
                'INSERT INTO order_items (order_id, title, quantity, price_cents)
                 VALUES (:order_id, :title, :quantity, :price_cents)'
            );

            foreach ($items as $item) {
                $itemStatement->execute([
                    'order_id' => $orderId,
                    'title' => $item['title'],
                    'quantity' => $item['quantity'],
                    'price_cents' => $item['price_cents'],
                ]);
            }

            $this->connection->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $exception;
        }
    }

    public function findByCustomer(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, customer_id, status, total_cents, created_at
             FROM orders WHERE customer_id = :customer_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }
}
