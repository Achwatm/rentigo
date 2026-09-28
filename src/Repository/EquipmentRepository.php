<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Equipment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Equipment>
 */
class EquipmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipment::class);
    }

    /**
     * @return Paginator<Equipment>
     */
    public function findPaginated(int $page, int $limit, ?int $categoryId = null, ?bool $active = null): Paginator
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.categories', 'c')
            ->addSelect('c')
            ->orderBy('e.id', 'ASC');

        if ($categoryId !== null) {
            $qb->andWhere(':cat MEMBER OF e.categories')
                ->setParameter('cat', $categoryId);
        }

        if ($active !== null) {
            $qb->andWhere('e.active = :active')
                ->setParameter('active', $active);
        }

        $query = $qb->getQuery()
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($query, fetchJoinCollection: true);
    }
}
