<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserCreationService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    /**
     * Validates, creates, and persists a new user.
     *
     * @throws InvalidUserDataException if email format is invalid or password is too short
     * @throws DuplicateEmailException  if the email is already registered
     */
    public function create(
        string $email,
        string $password,
        UserRole $role,
        ?User $supervisor = null,
        ?string $name = null,
    ): User {
        if (!\filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidUserDataException('Invalid email format.');
        }

        if (\strlen($password) < 6) {
            throw new InvalidUserDataException('Password must be at least 6 characters.');
        }

        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            throw new DuplicateEmailException('Email already registered.');
        }

        $user = new User();
        $user->setEmail($email);
        $user->setRole($role);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $user->setName($name);

        if ($supervisor !== null) {
            $user->setSupervisor($supervisor);
        }

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
