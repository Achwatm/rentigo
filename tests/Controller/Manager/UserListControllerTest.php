<?php

declare(strict_types=1);

namespace App\Tests\Controller\Manager;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class UserListControllerTest extends BaseApiTestCase
{
    public function testUnauthenticatedCannotListEmployees(): void
    {
        $this->jsonRequest('GET', '/api/manager/users');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    public function testRoleUserGetsForbidden(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testRoleEmployeeGetsForbidden(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testManagerSeesOnlyOwnEmployees(): void
    {
        $manager1 = $this->createUser('manager1@example.com', 'secret123', UserRole::MANAGER);
        $manager2 = $this->createUser('manager2@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('emp1@example.com', 'secret123', UserRole::EMPLOYEE, $manager1);
        $this->createUser('emp2@example.com', 'secret123', UserRole::EMPLOYEE, $manager1);
        $this->createUser('emp3@example.com', 'secret123', UserRole::EMPLOYEE, $manager2);

        $token = $this->getToken('manager1@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['items']);
        $this->assertSame(2, $data['total']);
        $emails = array_column($data['items'], 'email');
        $this->assertContains('emp1@example.com', $emails);
        $this->assertContains('emp2@example.com', $emails);
    }

    public function testManagerWithNoEmployeesSeesEmptyList(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(0, $data['items']);
        $this->assertSame(0, $data['total']);
    }

    public function testAdminSeesAllEmployees(): void
    {
        $manager1 = $this->createUser('manager1@example.com', 'secret123', UserRole::MANAGER);
        $manager2 = $this->createUser('manager2@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('emp1@example.com', 'secret123', UserRole::EMPLOYEE, $manager1);
        $this->createUser('emp2@example.com', 'secret123', UserRole::EMPLOYEE, $manager2);
        $this->createUser('emp3@example.com', 'secret123', UserRole::EMPLOYEE);

        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(3, $data['items']);
        $this->assertSame(3, $data['total']);
    }

    public function testResponseContainsExpectedFields(): void
    {
        $manager = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('emp@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('limit', $data);
        assert(is_array($data['items'][0]));
        $this->assertArrayHasKey('id', $data['items'][0]);
        $this->assertArrayHasKey('email', $data['items'][0]);
        $this->assertArrayHasKey('name', $data['items'][0]);
    }

    public function testPaginationLimitsResults(): void
    {
        $manager = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        for ($i = 1; $i <= 5; $i++) {
            $this->createUser("emp{$i}@example.com", 'secret123', UserRole::EMPLOYEE, $manager);
        }
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/users?page=1&limit=2', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['items']);
        $this->assertSame(5, $data['total']);
        $this->assertSame(1, $data['page']);
        $this->assertSame(2, $data['limit']);
    }

    public function testInvalidPageReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('GET', '/api/manager/users?page=0', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testInvalidLimitReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('GET', '/api/manager/users?limit=200', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }
}
