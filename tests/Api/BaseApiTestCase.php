<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Category;
use App\Entity\Equipment;
use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class BaseApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em     = static::getContainer()->get(EntityManagerInterface::class);

        $this->em->getConnection()->executeStatement('TRUNCATE "user", equipment, category RESTART IDENTITY CASCADE');
    }

    protected function createUser(string $email, string $password, UserRole $role = UserRole::USER, ?User $supervisor = null): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setRole($role);
        $user->setPassword($hasher->hashPassword($user, $password));

        if ($supervisor !== null) {
            $user->setSupervisor($supervisor);
        }

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function getToken(string $email, string $password): string
    {
        $this->client->request('POST', '/api/login', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'email'    => $email,
            'password' => $password,
        ]) ?: '{}');

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data) && isset($data['token']) && is_string($data['token']));

        return $data['token'];
    }

    /**
     * Returns a token for a freshly-created user with the given role.
     * The user is created with a predictable email derived from the role name.
     */
    protected function createAuthenticatedClient(UserRole $role, ?User $supervisor = null): string
    {
        $email    = \strtolower($role->name).'@test.example';
        $password = 'secret123';

        $this->createUser($email, $password, $role, $supervisor);

        return $this->getToken($email, $password);
    }

    protected function createCategory(string $name): Category
    {
        $category = new Category();
        $category->setName($name);
        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    /**
     * @param list<Category> $categories
     */
    protected function createEquipment(
        string $name,
        string $producer,
        string $productionDate,
        string $serialNumber,
        bool $active = true,
        array $categories = [],
    ): Equipment {
        $equipment = new Equipment();
        $equipment->setName($name);
        $equipment->setProducer($producer);
        $equipment->setProductionDate(new \DateTimeImmutable($productionDate));
        $equipment->setSerialNumber($serialNumber);
        $equipment->setActive($active);
        foreach ($categories as $category) {
            $equipment->addCategory($category);
        }
        $this->em->persist($equipment);
        $this->em->flush();

        return $equipment;
    }

    /**
     * @param array<string, mixed> $body
     */
    protected function jsonRequest(string $method, string $uri, array $body = [], ?string $token = null): void
    {
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($token !== null) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $this->client->request($method, $uri, [], [], $headers, $body !== [] ? (json_encode($body) ?: '{}') : '');
    }
}
