<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}
