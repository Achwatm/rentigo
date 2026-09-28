<?php

declare(strict_types=1);

namespace App\Tests\Controller\Employee;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class EmployeeControllerTest extends BaseApiTestCase
{
    public function testEmployeeMeReturnsProfile(): void
    {
        $manager  = $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $employee = $this->createUser('employee@example.com', 'secret123', UserRole::EMPLOYEE, $manager);
        $token    = $this->getToken('employee@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/employee/me', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('employee@example.com', $data['email']);
        $this->assertSame('ROLE_EMPLOYEE', $data['role']);
        $this->assertSame($manager->getId(), $data['supervisorId']);
    }

    public function testUserCannotAccessEmployeeEndpoint(): void
    {
        $this->createUser('user@example.com', 'secret123');
        $token = $this->getToken('user@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/employee/me', [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUnauthenticatedCannotAccessEmployeeEndpoint(): void
    {
        $this->jsonRequest('GET', '/api/employee/me');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }
}
