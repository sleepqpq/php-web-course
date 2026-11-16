<?php

declare(strict_types=1);

namespace App\Repository;

use mysqli;

final readonly class MysqliCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(private mysqli $connection)
    {
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, created_at FROM customers WHERE id = ?'
        );
        $statement->bind_param('i', $id);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();
        return $row === null ? null : $row;
    }

    public function findAll(): array
    {
        $result = $this->connection->query(
            'SELECT id, name, email, created_at FROM customers ORDER BY id'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, created_at FROM customers WHERE email = ?'
        );
        $statement->bind_param('s', $email);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();
        return $row === null ? null : $row;
    }

    public function create(string $name, string $email): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO customers (name, email) VALUES (?, ?)'
        );
        $statement->bind_param('ss', $name, $email);
        $statement->execute();
        $id = $this->connection->insert_id;
        $statement->close();
        return $id;
    }

    public function update(int $id, string $name, string $email): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE customers SET name = ?, email = ? WHERE id = ?'
        );
        $statement->bind_param('ssi', $name, $email, $id);
        $statement->execute();
        $changed = $statement->affected_rows > 0;
        $statement->close();
        return $changed;
    }

    public function delete(int $id): bool
    {
        $statement = $this->connection->prepare('DELETE FROM customers WHERE id = ?');
        $statement->bind_param('i', $id);
        $statement->execute();
        $deleted = $statement->affected_rows > 0;
        $statement->close();
        return $deleted;
    }

    public function findOrdersByCustomer(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, customer_id, status, total_cents, created_at
             FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC'
        );
        $statement->bind_param('i', $customerId);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }

    public function getCustomerOrderStats(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(id) AS total_orders,
                    COALESCE(SUM(total_cents), 0) AS total_spent_cents
             FROM orders WHERE customer_id = ?'
        );
        $statement->bind_param('i', $customerId);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();
        return $row ?? ['total_orders' => 0, 'total_spent_cents' => 0];
    }

    public function findCustomersWithoutOrders(): array
    {
        $result = $this->connection->query(
            'SELECT c.id, c.name, c.email
             FROM customers c
             LEFT JOIN orders o ON o.customer_id = c.id
             WHERE o.id IS NULL
             ORDER BY c.id'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTopCustomersByRevenue(int $limit = 5): array
    {
        $safeLimit = max(1, min($limit, 100));
        $statement = $this->connection->prepare(
            "SELECT c.id, c.name, c.email,
                    COUNT(o.id) AS completed_orders,
                    COALESCE(SUM(o.total_cents), 0) AS total_spent_cents
             FROM customers c
             INNER JOIN orders o ON o.customer_id = c.id
             WHERE o.status = 'completed'
             GROUP BY c.id, c.name, c.email
             ORDER BY total_spent_cents DESC
             LIMIT ?"
        );
        $statement->bind_param('i', $safeLimit);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }
}
