<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Media> */
final class MediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    /** @return list<Media> */
    public function findForProductIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return $this->createQueryBuilder('media')
            ->andWhere('media.product IN (:productIds)')
            ->setParameter('productIds', $productIds)
            ->orderBy('media.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
