<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use App\Entity\SalesOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<SalesOrder> */
final class SalesOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, SalesOrder::class); }
    /** @return list<SalesOrder> */
    public function findByPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): array
    {
        $query = $this->createQueryBuilder('o')
            ->leftJoin('o.customer', 'customer')->addSelect('customer')
            ->leftJoin('o.items', 'item')->addSelect('item')
            ->leftJoin('item.product', 'product')->addSelect('product');
        if ($from !== null) { $query->andWhere('o.createdAt >= :from')->setParameter('from', $from); }
        if ($to !== null) { $query->andWhere('o.createdAt <= :to')->setParameter('to', $to); }
        return $query->orderBy('o.createdAt', 'DESC')->getQuery()->getResult();
    }
    /** @return list<SalesOrder> */
    public function findByCustomer(Customer $customer): array
    {
        return $this->createQueryBuilder('o')->leftJoin('o.items', 'item')->addSelect('item')->andWhere('o.customer = :customer')->setParameter('customer', $customer)->orderBy('o.createdAt', 'DESC')->getQuery()->getResult();
    }
    /** @return list<SalesOrder> */
    public function findByStatus(string $status): array { return $this->createQueryBuilder('o')->andWhere('o.status = :status')->setParameter('status', $status)->orderBy('o.createdAt', 'DESC')->getQuery()->getResult(); }
    public function findWithItems(int $id): ?SalesOrder
    {
        return $this->createQueryBuilder('o')->leftJoin('o.customer', 'customer')->addSelect('customer')->leftJoin('o.items', 'item')->addSelect('item')->leftJoin('item.product', 'product')->addSelect('product')->andWhere('o.id = :id')->setParameter('id', $id)->getQuery()->getOneOrNullResult();
    }
    /** @return array{items:list<SalesOrder>,total:int} */
    public function findApiPage(string $search, ?string $status, string $sort, string $direction, int $page, int $limit): array
    {
        $sortFields = [
            'createdAt' => 'o.createdAt',
            'orderNumber' => 'o.orderNumber',
            'status' => 'o.status',
        ];
        $sortField = $sortFields[$sort] ?? $sortFields['createdAt'];
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        // Do not fetch-join the items collection here: LIMIT/OFFSET must paginate root orders.
        $query = $this->createQueryBuilder('o')
            ->leftJoin('o.customer', 'customer')->addSelect('customer');
        $count = $this->createQueryBuilder('countOrder')
            ->select('COUNT(DISTINCT countOrder.id)')
            ->leftJoin('countOrder.customer', 'countCustomer');

        if ($search !== '') {
            $query->andWhere('(o.orderNumber LIKE :search OR customer.name LIKE :search OR customer.email LIKE :search)')
                ->setParameter('search', '%' . $search . '%');
            $count->andWhere('(countOrder.orderNumber LIKE :search OR countCustomer.name LIKE :search OR countCustomer.email LIKE :search)')
                ->setParameter('search', '%' . $search . '%');
        }
        if ($status !== null) {
            $query->andWhere('o.status = :status')->setParameter('status', $status);
            $count->andWhere('countOrder.status = :status')->setParameter('status', $status);
        }

        $total = (int) $count->getQuery()->getSingleScalarResult();
        $items = $query->orderBy($sortField, $direction)
            ->addOrderBy('o.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()->getResult();

        return ['items' => $items, 'total' => $total];
    }

    /** @return array{items:list<SalesOrder>,order_totals:array<int,int>,totalItems:int,page:int,perPage:int,totalPages:int} */
    public function findPaginatedByStatus(?string $status, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page); $perPage = max(1, min(50, $perPage));
        $count = $this->createQueryBuilder('c')->select('COUNT(c.id)');
        $query = $this->createQueryBuilder('o')->leftJoin('o.customer', 'customer')->addSelect('customer');
        if ($status !== null && $status !== '') { $count->andWhere('c.status = :status')->setParameter('status', $status); $query->andWhere('o.status = :status')->setParameter('status', $status); }
        $totalItems = (int) $count->getQuery()->getSingleScalarResult();
        $items = $query->orderBy('o.createdAt', 'DESC')->addOrderBy('o.id', 'DESC')->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage)->getQuery()->getResult();
        return ['items' => $items, 'order_totals' => $this->totalsFor($items), 'totalItems' => $totalItems, 'page' => $page, 'perPage' => $perPage, 'totalPages' => max(1, (int) ceil($totalItems / $perPage))];
    }
    /** @param list<SalesOrder> $orders @return array<int,int> */
    private function totalsFor(array $orders): array
    {
        $ids = array_values(array_filter(array_map(static fn (SalesOrder $o): ?int => $o->getId(), $orders)));
        if ($ids === []) { return []; }
        $rows = $this->createQueryBuilder('o')->select('o.id AS id, COALESCE(SUM(item.quantity * item.unitPriceCents),0) AS totalCents')->leftJoin('o.items', 'item')->andWhere('o.id IN (:ids)')->setParameter('ids', $ids)->groupBy('o.id')->getQuery()->getScalarResult();
        $totals = []; foreach ($rows as $row) { $totals[(int) $row['id']] = (int) $row['totalCents']; } return $totals;
    }
    /** @return list<array{orderId:string,subtotalCents:string}> */
    public function findOrderRevenueRows(?\DateTimeImmutable $from = null): array
    {
        $query = $this->createQueryBuilder('o')->select('o.id AS orderId, COALESCE(SUM(item.quantity * item.unitPriceCents),0) AS subtotalCents')->leftJoin('o.items', 'item')->andWhere('o.status <> :cancelled')->setParameter('cancelled', 'cancelled')->groupBy('o.id');
        if ($from !== null) { $query->andWhere('o.createdAt >= :from')->setParameter('from', $from); }
        return $query->getQuery()->getScalarResult();
    }
    /** @return array<string,int> */
    public function countByStatusForPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): array
    {
        $query = $this->createQueryBuilder('o')->select('o.status AS status, COUNT(o.id) AS total')->groupBy('o.status');
        if ($from !== null) { $query->andWhere('o.createdAt >= :from')->setParameter('from', $from); }
        if ($to !== null) { $query->andWhere('o.createdAt <= :to')->setParameter('to', $to); }
        $counts = ['new' => 0, 'confirmed' => 0, 'paid' => 0, 'shipped' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($query->getQuery()->getScalarResult() as $row) { $counts[(string) $row['status']] = (int) $row['total']; }
        return $counts;
    }
    public function countAll(): int { return (int) $this->createQueryBuilder('o')->select('COUNT(o.id)')->getQuery()->getSingleScalarResult(); }
}
