<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->count(['role' => $role]) > 0;
    }

    /** @return list<User> */
    public function findBySupervisor(User $supervisor): array
    {
        /** @var list<User> */
        return $this->findBy(['supervisor' => $supervisor]);
    }

    /** @return list<User> */
    public function findByRole(UserRole $role): array
    {
        /** @var list<User> */
        return $this->findBy(['role' => $role]);
    }

    /** @return Paginator<User> */
    public function findPaginatedByRole(UserRole $role, int $page, int $limit): Paginator
    {
        $query = $this->createQueryBuilder('u')
            ->where('u.role = :role')
            ->setParameter('role', $role)
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($query);
    }

    /** @return Paginator<User> */
    public function findPaginatedBySupervisor(User $supervisor, int $page, int $limit): Paginator
    {
        $query = $this->createQueryBuilder('u')
            ->where('u.supervisor = :supervisor')
            ->setParameter('supervisor', $supervisor)
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($query);
    }
}
