<?php

declare(strict_types=1);

namespace App\Tests\Controller\Manager;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class EmployeeManagementControllerTest extends BaseApiTestCase
{
    public function testCreateEmployee(): void
    {
        $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/manager/employees', [
            'email'    => 'emp@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('emp@example.com', $data['email']);
        $this->assertSame('ROLE_EMPLOYEE', $data['role']);
        $this->assertNotNull($data['supervisorId']);
    }

    public function testListEmployees(): void
    {
        $manager  = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $this->createUser('emp1@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $this->createUser('emp2@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/employees', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data);
    }

    public function testManagerCannotAccessOtherManagersEmployee(): void
    {
        $manager1 = $this->createUser('manager1@example.com', 'secret123', UserRole::MANAGER);
        $manager2 = $this->createUser('manager2@example.com', 'secret123', UserRole::MANAGER);
        $employee = $this->createUser('emp@example.com', 'secret123', UserRole::EMPLOYEE, $manager1);

        $token = $this->getToken('manager2@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/employees/'.$employee->getId(), [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testManagerCanAccessOwnEmployee(): void
    {
        $manager  = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $employee = $this->createUser('emp@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $token    = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/employees/'.$employee->getId(), [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateEmployee(): void
    {
        $manager  = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $employee = $this->createUser('emp@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $token    = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('PATCH', '/api/manager/employees/'.$employee->getId(), [
            'email' => 'updated@example.com',
        ], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('updated@example.com', $data['email']);
    }

    public function testNonManagerCannotCreateEmployee(): void
    {
        $this->createUser('user@example.com', 'secret123');
        $token = $this->getToken('user@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/manager/employees', [
            'email'    => 'emp@example.com',
            'password' => 'secret123',
        ], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testGetNonExistentEmployee(): void
    {
        $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/manager/employees/99999', [], $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }
}
