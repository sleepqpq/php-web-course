<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
final class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, Product::class); }
    public function countAll(): int { return (int) $this->createQueryBuilder('p')->select('COUNT(p.id)')->getQuery()->getSingleScalarResult(); }
    /** @return list<Product> */
    public function findActiveProducts(): array { return $this->createQueryBuilder('product')->andWhere('product.active = true')->orderBy('product.name')->getQuery()->getResult(); }
    /** @return list<array{id:string,name:string,sku:string,quantitySold:string}> */
    public function findTopSellingProducts(int $limit = 5, ?\DateTimeImmutable $from = null): array
    {
        $join = 'salesOrder.status <> :cancelled';
        if ($from !== null) { $join .= ' AND salesOrder.createdAt >= :from'; }
        $query = $this->createQueryBuilder('product')
            ->select('product.id AS id, product.name AS name, product.sku AS sku, COALESCE(SUM(CASE WHEN salesOrder.id IS NOT NULL THEN item.quantity ELSE 0 END), 0) AS quantitySold')
            ->leftJoin('product.orderItems', 'item')
            ->leftJoin('item.salesOrder', 'salesOrder', 'WITH', $join)
            ->setParameter('cancelled', 'cancelled')
            ->groupBy('product.id, product.name, product.sku')
            ->orderBy('quantitySold', 'DESC')->addOrderBy('product.name', 'ASC');
        if ($from !== null) { $query->setParameter('from', $from); }
        return $query->setMaxResults(max(1, min(20, $limit)))->getQuery()->getScalarResult();
    }
}
