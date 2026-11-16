<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final readonly class PdoCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(private PDO $connection)
    {
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, created_at FROM customers WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function findAll(): array
    {
        return $this->connection
            ->query('SELECT id, name, email, created_at FROM customers ORDER BY id')
            ->fetchAll();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, created_at FROM customers WHERE email = :email'
        );
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function create(string $name, string $email): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO customers (name, email) VALUES (:name, :email)'
        );
        $statement->execute(['name' => $name, 'email' => $email]);
        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, string $name, string $email): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE customers SET name = :name, email = :email WHERE id = :id'
        );
        $statement->execute(['name' => $name, 'email' => $email, 'id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $statement = $this->connection->prepare('DELETE FROM customers WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        return $statement->rowCount() > 0;
    }

    public function findOrdersByCustomer(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, customer_id, status, total_cents, created_at
             FROM orders WHERE customer_id = :customer_id ORDER BY created_at DESC, id DESC'
        );
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function getCustomerOrderStats(int $customerId): array
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(id) AS total_orders,
                    COALESCE(SUM(total_cents), 0) AS total_spent_cents
             FROM orders WHERE customer_id = :customer_id'
        );
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch();
    }

    public function findCustomersWithoutOrders(): array
    {
        return $this->connection->query(
            'SELECT c.id, c.name, c.email
             FROM customers c
             LEFT JOIN orders o ON o.customer_id = c.id
             WHERE o.id IS NULL
             ORDER BY c.id'
        )->fetchAll();
    }

    public function getTopCustomersByRevenue(int $limit = 5): array
    {
        $statement = $this->connection->prepare(
            "SELECT c.id, c.name, c.email,
                    COUNT(o.id) AS completed_orders,
                    COALESCE(SUM(o.total_cents), 0) AS total_spent_cents
             FROM customers c
             INNER JOIN orders o ON o.customer_id = c.id
             WHERE o.status = 'completed'
             GROUP BY c.id, c.name, c.email
             ORDER BY total_spent_cents DESC
             LIMIT :limit"
        );
        $statement->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }
}
