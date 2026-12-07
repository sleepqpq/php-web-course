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
    /** @return array{items:list<Product>,total:int} */
    public function findApiPage(string $search, ?bool $active, string $sort, string $direction, int $page, int $limit): array
    {
        $sortFields = [
            'name' => 'product.name',
            'sku' => 'product.sku',
            'priceCents' => 'product.priceCents',
            'createdAt' => 'product.createdAt',
        ];
        $sortField = $sortFields[$sort] ?? $sortFields['name'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $query = $this->createQueryBuilder('product');
        $count = $this->createQueryBuilder('countProduct')->select('COUNT(countProduct.id)');
        foreach ([[$query, 'product'], [$count, 'countProduct']] as [$builder, $alias]) {
            if ($search !== '') {
                $builder->andWhere(sprintf('(%1$s.name LIKE :search OR %1$s.sku LIKE :search)', $alias))
                    ->setParameter('search', '%' . $search . '%');
            }
            if ($active !== null) {
                $builder->andWhere($alias . '.active = :active')->setParameter('active', $active);
            }
        }

        $total = (int) $count->getQuery()->getSingleScalarResult();
        $items = $query->orderBy($sortField, $direction)
            ->addOrderBy('product.id', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()->getResult();

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<array{id:string,name:string,sku:string,quantitySold:string}> */
    public function findTopSellingProducts(int $limit = 5, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): array
    {
        $join = 'salesOrder.status <> :cancelled';
        if ($from !== null) { $join .= ' AND salesOrder.createdAt >= :from'; }
        if ($to !== null) { $join .= ' AND salesOrder.createdAt <= :to'; }
        $query = $this->createQueryBuilder('product')
            ->select('product.id AS id, product.name AS name, product.sku AS sku, COALESCE(SUM(CASE WHEN salesOrder.id IS NOT NULL THEN item.quantity ELSE 0 END), 0) AS quantitySold')
            ->leftJoin('product.orderItems', 'item')
            ->leftJoin('item.salesOrder', 'salesOrder', 'WITH', $join)
            ->setParameter('cancelled', 'cancelled')
            ->groupBy('product.id, product.name, product.sku')
            ->orderBy('quantitySold', 'DESC')->addOrderBy('product.name', 'ASC');
        if ($from !== null) { $query->setParameter('from', $from); }
        if ($to !== null) { $query->setParameter('to', $to); }
        return $query->setMaxResults(max(1, min(20, $limit)))->getQuery()->getScalarResult();
    }
}
