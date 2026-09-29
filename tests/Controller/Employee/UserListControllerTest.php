<?php

declare(strict_types=1);

namespace App\Tests\Controller\Employee;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class UserListControllerTest extends BaseApiTestCase
{
    public function testUnauthenticatedCannotListUsers(): void
    {
        $this->jsonRequest('GET', '/api/employee/users');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    public function testRoleUserGetsForbidden(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testEmployeeCanListUsers(): void
    {
        $this->createUser('user1@example.com', 'secret123', UserRole::USER);
        $this->createUser('user2@example.com', 'secret123', UserRole::USER);
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertCount(2, $data['items']);
        $this->assertSame(2, $data['total']);
    }

    public function testManagerCanListUsers(): void
    {
        $this->createUser('user1@example.com', 'secret123', UserRole::USER);
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(1, $data['items']);
        $this->assertSame(1, $data['total']);
    }

    public function testAdminCanListUsers(): void
    {
        $this->createUser('user1@example.com', 'secret123', UserRole::USER);
        $this->createUser('user2@example.com', 'secret123', UserRole::USER);
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['items']);
        $this->assertSame(2, $data['total']);
    }

    public function testResponseContainsExpectedFields(): void
    {
        $this->createUser('user1@example.com', 'secret123', UserRole::USER);
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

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

    public function testOnlyRoleUserUsersAreReturned(): void
    {
        $this->createUser('user@example.com', 'secret123', UserRole::USER);
        $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(1, $data['items']);
        $this->assertSame('user@example.com', $data['items'][0]['email']);
    }

    public function testPaginationLimitsResults(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->createUser("user{$i}@example.com", 'secret123', UserRole::USER);
        }
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users?page=1&limit=2', [], $token);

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
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users?page=0', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testInvalidLimitReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/employee/users?limit=200', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }
}
