<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class ManagerManagementControllerTest extends BaseApiTestCase
{
    public function testAdminCanCreateManager(): void
    {
        $this->createUser('admin@example.com', 'secret123', UserRole::ADMIN);
        $token = $this->getToken('admin@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/admin/managers', [
            'email'    => 'mgr@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('mgr@example.com', $data['email']);
        $this->assertSame('ROLE_MANAGER', $data['role']);
    }

    public function testManagerCannotAccessAdminEndpoint(): void
    {
        $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/admin/managers', [
            'email'    => 'mgr2@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUserCannotAccessAdminEndpoint(): void
    {
        $this->createUser('user@example.com', 'secret123');
        $token = $this->getToken('user@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/admin/managers', [
            'email'    => 'mgr@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateManagerDuplicateEmail(): void
    {
        $this->createUser('admin@example.com', 'secret123', UserRole::ADMIN);
        $this->createUser('existing@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->getToken('admin@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/admin/managers', [
            'email'    => 'existing@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(409, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateManagerMissingFields(): void
    {
        $this->createUser('admin@example.com', 'secret123', UserRole::ADMIN);
        $token = $this->getToken('admin@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/admin/managers', ['email' => 'mgr@example.com'], $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testAdminCanListManagers(): void
    {
        $this->createUser('mgr1@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('mgr2@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['items']);
        $this->assertSame(2, $data['total']);
    }

    public function testManagerCannotListManagers(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testEmployeeCannotListManagers(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUserCannotListManagers(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testListManagersReturnsExpectedFields(): void
    {
        $this->createUser('mgr@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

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

    public function testListManagersOnlyReturnsManagers(): void
    {
        $this->createUser('mgr@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('emp@example.com', 'secret123', UserRole::EMPLOYEE);
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(1, $data['items']);
        $this->assertSame('mgr@example.com', $data['items'][0]['email']);
    }

    public function testListManagersPaginationLimitsResults(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->createUser("mgr{$i}@example.com", 'secret123', UserRole::MANAGER);
        }
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers?page=1&limit=2', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['items']);
        $this->assertSame(5, $data['total']);
        $this->assertSame(1, $data['page']);
        $this->assertSame(2, $data['limit']);
    }

    public function testListManagersInvalidPageReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers?page=0', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testListManagersInvalidLimitReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('GET', '/api/admin/managers?limit=200', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }
}
