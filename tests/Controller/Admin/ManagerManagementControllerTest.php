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
}
