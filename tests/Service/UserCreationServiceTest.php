<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Repository\UserRepository;
use App\Service\UserCreationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserCreationServiceTest extends TestCase
{
    /** @var MockObject&UserRepository */
    private UserRepository $repository;
    /** @var MockObject&EntityManagerInterface */
    private EntityManagerInterface $em;
    /** @var MockObject&UserPasswordHasherInterface */
    private UserPasswordHasherInterface $hasher;
    private UserCreationService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(UserRepository::class);
        $this->em         = $this->createMock(EntityManagerInterface::class);
        $this->hasher     = $this->createMock(UserPasswordHasherInterface::class);
        $this->service    = new UserCreationService($this->repository, $this->em, $this->hasher);
    }

    public function testCreateUserSuccess(): void
    {
        $this->repository->method('findOneBy')->willReturn(null);
        $this->hasher->method('hashPassword')->willReturn('hashed_password');
        $this->em->expects($this->once())->method('persist')->with($this->isInstanceOf(User::class));
        $this->em->expects($this->once())->method('flush');

        $user = $this->service->create('user@example.com', 'secret123', UserRole::USER);

        $this->assertSame('user@example.com', $user->getEmail());
        $this->assertSame(UserRole::USER, $user->getRole());
        $this->assertSame('hashed_password', $user->getPassword());
        $this->assertNull($user->getSupervisor());
    }

    public function testCreateWithSupervisor(): void
    {
        $supervisor = new User();
        $this->repository->method('findOneBy')->willReturn(null);
        $this->hasher->method('hashPassword')->willReturn('hashed');

        $employee = $this->service->create('emp@example.com', 'secret123', UserRole::EMPLOYEE, $supervisor);

        $this->assertSame(UserRole::EMPLOYEE, $employee->getRole());
        $this->assertSame($supervisor, $employee->getSupervisor());
    }

    public function testCreateAdminRole(): void
    {
        $this->repository->method('findOneBy')->willReturn(null);
        $this->hasher->method('hashPassword')->willReturn('hashed');

        $admin = $this->service->create('admin@example.com', 'secret123', UserRole::ADMIN);

        $this->assertSame(UserRole::ADMIN, $admin->getRole());
    }

    public function testInvalidEmailThrowsInvalidUserDataException(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->expectExceptionMessage('Invalid email format.');

        $this->service->create('not-an-email', 'secret123', UserRole::USER);
    }

    public function testEmptyEmailThrowsInvalidUserDataException(): void
    {
        $this->expectException(InvalidUserDataException::class);

        $this->service->create('', 'secret123', UserRole::USER);
    }

    public function testShortPasswordThrowsInvalidUserDataException(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->expectExceptionMessage('Password must be at least 6 characters.');

        $this->service->create('user@example.com', '12345', UserRole::USER);
    }

    public function testFiveCharPasswordThrowsInvalidUserDataException(): void
    {
        $this->expectException(InvalidUserDataException::class);

        $this->service->create('user@example.com', 'abcde', UserRole::USER);
    }

    public function testSixCharPasswordIsAccepted(): void
    {
        $this->repository->method('findOneBy')->willReturn(null);
        $this->hasher->method('hashPassword')->willReturn('hashed');

        $user = $this->service->create('user@example.com', 'abcdef', UserRole::USER);

        $this->assertSame('user@example.com', $user->getEmail());
    }

    public function testDuplicateEmailThrowsDuplicateEmailException(): void
    {
        $existing = new User();
        $this->repository->method('findOneBy')->willReturn($existing);

        $this->expectException(DuplicateEmailException::class);
        $this->expectExceptionMessage('Email already registered.');

        $this->service->create('user@example.com', 'secret123', UserRole::USER);
    }

    public function testPersistAndFlushAreNotCalledOnValidationFailure(): void
    {
        $this->em->expects($this->never())->method('persist');
        $this->em->expects($this->never())->method('flush');

        try {
            $this->service->create('not-an-email', 'secret123', UserRole::USER);
        } catch (InvalidUserDataException) {
        }
    }

    public function testPersistAndFlushAreNotCalledOnDuplicateEmail(): void
    {
        $this->repository->method('findOneBy')->willReturn(new User());
        $this->em->expects($this->never())->method('persist');
        $this->em->expects($this->never())->method('flush');

        try {
            $this->service->create('user@example.com', 'secret123', UserRole::USER);
        } catch (DuplicateEmailException) {
        }
    }
}
