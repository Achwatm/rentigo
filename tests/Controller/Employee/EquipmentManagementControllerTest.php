<?php

declare(strict_types=1);

namespace App\Tests\Controller\Employee;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class EquipmentManagementControllerTest extends BaseApiTestCase
{
    /** @return array<string, mixed> */
    private function validPayload(string $serial = 'SN-TEST-001'): array
    {
        return [
            'name'           => 'Test Laptop',
            'producer'       => 'Dell',
            'productionDate' => '2022-06-15',
            'serialNumber'   => $serial,
            'active'         => true,
            'categoryIds'    => [],
        ];
    }

    // --- 401 unauthenticated ---

    public function testCreateUnauthenticated(): void
    {
        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload());

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    // --- Role access ---

    public function testRoleUserGetsForbiddenOnCreate(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload(), $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testEmployeeCanCreateEquipment(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload(), $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('Test Laptop', $data['name']);
        $this->assertSame('Dell', $data['producer']);
        $this->assertSame('2022-06-15', $data['productionDate']);
        $this->assertSame('SN-TEST-001', $data['serialNumber']);
        $this->assertTrue($data['active']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testManagerCanCreateEquipment(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload('SN-MGR-001'), $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
    }

    public function testAdminCanCreateEquipment(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload('SN-ADM-001'), $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
    }

    // --- Update ---

    public function testEmployeeCanUpdateEquipment(): void
    {
        $equipment = $this->createEquipment('Old Name', 'Dell', '2022-01-01', 'SN-UPD-001');
        $token     = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('PUT', '/api/employee/equipment/'.$equipment->getId(), [
            'name'           => 'New Name',
            'producer'       => 'HP',
            'productionDate' => '2022-03-10',
            'serialNumber'   => 'SN-UPD-001',
            'active'         => false,
        ], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('New Name', $data['name']);
        $this->assertSame('HP', $data['producer']);
        $this->assertFalse($data['active']);
    }

    public function testUpdateWithOwnSerialNumberSucceeds(): void
    {
        $equipment = $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-SAME-001');
        $token     = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('PUT', '/api/employee/equipment/'.$equipment->getId(), [
            'name'           => 'Laptop Updated',
            'producer'       => 'Dell',
            'productionDate' => '2022-01-01',
            'serialNumber'   => 'SN-SAME-001', // same serial — must succeed
        ], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function testUpdateNonExistentEquipmentReturns404(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('PUT', '/api/employee/equipment/99999', $this->validPayload(), $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // --- Delete ---

    public function testEmployeeCanDeleteEquipment(): void
    {
        $equipment = $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-DEL-002');
        $token     = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('DELETE', '/api/employee/equipment/'.$equipment->getId(), [], $token);

        $this->assertSame(204, $this->client->getResponse()->getStatusCode());
    }

    public function testDeleteNonExistentEquipmentReturns404(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('DELETE', '/api/employee/equipment/99999', [], $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // --- Validation ---

    public function testDuplicateSerialNumberReturns422(): void
    {
        $this->createEquipment('Existing', 'Dell', '2022-01-01', 'SN-DUP-001');
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('POST', '/api/employee/equipment', $this->validPayload('SN-DUP-001'), $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('serialNumber', $data['errors']);
    }

    public function testFutureProductionDateReturns422(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $future  = (new \DateTimeImmutable('+1 year'))->format('Y-m-d');
        $payload = $this->validPayload('SN-FUT-001');
        $payload['productionDate'] = $future;

        $this->jsonRequest('POST', '/api/employee/equipment', $payload, $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('productionDate', $data['errors']);
    }

    public function testNonExistentCategoryIdReturns422(): void
    {
        $token   = $this->createAuthenticatedClient(UserRole::EMPLOYEE);
        $payload = $this->validPayload('SN-CAT-001');
        $payload['categoryIds'] = [99999];

        $this->jsonRequest('POST', '/api/employee/equipment', $payload, $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('errors', $data);
    }

    // --- Categories ---

    public function testEquipmentCanBeAssignedToMultipleCategories(): void
    {
        $cat1  = $this->createCategory('Electronics');
        $cat2  = $this->createCategory('Audio-Visual');
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $payload               = $this->validPayload('SN-MULTI-001');
        $payload['categoryIds'] = [$cat1->getId(), $cat2->getId()];

        $this->jsonRequest('POST', '/api/employee/equipment', $payload, $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data['categories']);
    }

    public function testEmployeeCannotManageCategories(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => 'New Cat'], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }
}
