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
    /** @return array{items:list<Customer>,total:int} */
    public function findApiPage(string $search, ?bool $active, string $sort, string $direction, int $page, int $limit): array
    {
        $sortFields = [
            'name' => 'customer.name',
            'email' => 'customer.email',
            'createdAt' => 'customer.createdAt',
        ];
        $sortField = $sortFields[$sort] ?? $sortFields['name'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $query = $this->createQueryBuilder('customer');
        $count = $this->createQueryBuilder('countCustomer')->select('COUNT(countCustomer.id)');

        foreach ([[$query, 'customer'], [$count, 'countCustomer']] as [$builder, $alias]) {
            if ($search !== '') {
                $builder->andWhere(sprintf('(%1$s.name LIKE :search OR %1$s.email LIKE :search OR %1$s.phone LIKE :search OR %1$s.company LIKE :search)', $alias))
                    ->setParameter('search', '%' . $search . '%');
            }
            if ($active !== null) {
                $builder->andWhere($alias . '.active = :active')->setParameter('active', $active);
            }
        }

        $total = (int) $count->getQuery()->getSingleScalarResult();
        $items = $query->orderBy($sortField, $direction)
            ->addOrderBy('customer.id', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()->getResult();

        return ['items' => $items, 'total' => $total];
    }

    /** DQL-отчёт по выручке клиентов. @return list<array{id:string,name:string,email:string,revenueCents:string}> */
    public function findTopByRevenue(int $limit = 5, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): array
    {
        $join = 'salesOrder.status <> :cancelled';
        if ($from !== null) { $join .= ' AND salesOrder.createdAt >= :from'; }
        if ($to !== null) { $join .= ' AND salesOrder.createdAt <= :to'; }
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
        if ($to !== null) { $query->setParameter('to', $to); }
        return $query->setMaxResults(max(1, min(20, $limit)))->getScalarResult();
    }
    public function countCreatedBetween(?\DateTimeImmutable $from, ?\DateTimeImmutable $to): int
    {
        if ($from === null && $to === null) { return $this->countAll(); }
        $query = $this->createQueryBuilder('customer')->select('COUNT(customer.id)');
        if ($from !== null) { $query->andWhere('customer.createdAt >= :from')->setParameter('from', $from); }
        if ($to !== null) { $query->andWhere('customer.createdAt <= :to')->setParameter('to', $to); }
        return (int) $query->getQuery()->getSingleScalarResult();
    }
    public function countActive(): int { return (int) $this->createQueryBuilder('c')->select('COUNT(c.id)')->andWhere('c.active = true')->getQuery()->getSingleScalarResult(); }
    public function countAll(): int { return (int) $this->createQueryBuilder('c')->select('COUNT(c.id)')->getQuery()->getSingleScalarResult(); }
}
