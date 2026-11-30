<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Customer> */
final class CustomerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Customer::class); }
    /** @return list<Customer> */
    public function findActiveCustomers(): array { return $this->createQueryBuilder('customer')->andWhere('customer.active = true')->orderBy('customer.name', 'ASC')->getQuery()->getResult(); }
    /** @return list<Customer> */
    public function searchAndSort(string $search = '', string $sort = 'name'): array
    {
        $sortField = ['name' => 'customer.name', 'email' => 'customer.email'][$sort] ?? 'customer.name';
        $query = $this->createQueryBuilder('customer');
        if ($search !== '') { $query->andWhere('(customer.name LIKE :search OR customer.email LIKE :search OR customer.phone LIKE :search OR customer.company LIKE :search)')->setParameter('search', '%' . $search . '%'); }
        return $query->orderBy($sortField, 'ASC')->getQuery()->getResult();
    }
    /** DQL-отчёт по выручке клиентов. @return list<array{id:string,name:string,email:string,revenueCents:string}> */
    public function findTopByRevenue(int $limit = 5, ?\DateTimeImmutable $from = null): array
    {
        $join = 'salesOrder.status <> :cancelled';
        if ($from !== null) { $join .= ' AND salesOrder.createdAt >= :from'; }
        $query = $this->getEntityManager()->createQuery(<<<DQL
            SELECT customer.id AS id, customer.name AS name, customer.email AS email,
                   COALESCE(SUM(item.quantity * item.unitPriceCents), 0) AS revenueCents
            FROM App\Entity\Customer customer
            LEFT JOIN customer.salesOrders salesOrder WITH {$join}
            LEFT JOIN salesOrder.items item
            GROUP BY customer.id, customer.name, customer.email
            ORDER BY revenueCents DESC, customer.name ASC
            DQL);
        $query->setParameter('cancelled', 'cancelled');
        if ($from !== null) { $query->setParameter('from', $from); }
        return $query->setMaxResults(max(1, min(20, $limit)))->getScalarResult();
    }
    public function countActive(): int { return (int) $this->createQueryBuilder('c')->select('COUNT(c.id)')->andWhere('c.active = true')->getQuery()->getSingleScalarResult(); }
    public function countAll(): int { return (int) $this->createQueryBuilder('c')->select('COUNT(c.id)')->getQuery()->getSingleScalarResult(); }
}
