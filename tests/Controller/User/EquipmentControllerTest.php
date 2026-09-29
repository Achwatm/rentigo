<?php

declare(strict_types=1);

namespace App\Tests\Controller\User;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class EquipmentControllerTest extends BaseApiTestCase
{
    // --- 401 unauthenticated ---

    public function testListUnauthenticated(): void
    {
        $this->jsonRequest('GET', '/api/equipment');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    public function testGetUnauthenticated(): void
    {
        $this->jsonRequest('GET', '/api/equipment/1');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    // --- ROLE_USER can read ---

    public function testUserCanListEquipment(): void
    {
        $cat = $this->createCategory('Electronics');
        $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-001', true, [$cat]);
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('limit', $data);
        $this->assertCount(1, $data['items']);
        $this->assertSame('Laptop', $data['items'][0]['name']);
        $this->assertSame('Dell', $data['items'][0]['producer']);
        $this->assertSame('2022-01-01', $data['items'][0]['productionDate']);
        $this->assertSame('SN-001', $data['items'][0]['serialNumber']);
        $this->assertTrue($data['items'][0]['active']);
        $this->assertCount(1, $data['items'][0]['categories']);
        $this->assertArrayHasKey('imagePath', $data['items'][0]);
    }

    public function testUserCanGetEquipment(): void
    {
        $equipment = $this->createEquipment('Monitor', 'Samsung', '2021-06-15', 'SN-MON-001');
        $token     = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment/'.$equipment->getId(), [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('Monitor', $data['name']);
    }

    public function testGetNonExistentEquipmentReturns404(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment/99999', [], $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // --- ROLE_USER gets 403 on write operations ---

    public function testUserCannotCreateEquipment(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('POST', '/api/employee/equipment', [
            'name'           => 'Laptop',
            'producer'       => 'Dell',
            'productionDate' => '2022-01-01',
            'serialNumber'   => 'SN-TEST-001',
        ], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUserCannotUpdateEquipment(): void
    {
        $equipment = $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-UPD-001');
        $token     = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('PUT', '/api/employee/equipment/'.$equipment->getId(), [
            'name'           => 'New Name',
            'producer'       => 'Dell',
            'productionDate' => '2022-01-01',
            'serialNumber'   => 'SN-UPD-001',
        ], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testUserCannotDeleteEquipment(): void
    {
        $equipment = $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-DEL-001');
        $token     = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('DELETE', '/api/employee/equipment/'.$equipment->getId(), [], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    // --- Pagination ---

    public function testPaginationReturnsCorrectNumberOfItems(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        for ($i = 1; $i <= 5; $i++) {
            $this->createEquipment("Item $i", 'Maker', '2022-01-01', sprintf('SN-PAG-%03d', $i));
        }

        $this->jsonRequest('GET', '/api/equipment?page=1&limit=3', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(3, $data['items']);
        $this->assertSame(5, $data['total']);
        $this->assertSame(1, $data['page']);
        $this->assertSame(3, $data['limit']);
    }

    public function testInvalidPageReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment?page=0', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    public function testInvalidLimitReturns400(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment?limit=0', [], $token);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    // --- Filters ---

    public function testFilterByCategoryReturnsCorrectItemsWithAllCategories(): void
    {
        $electronics = $this->createCategory('Electronics');
        $av          = $this->createCategory('Audio-Visual');

        // This item belongs to both categories
        $this->createEquipment('Webcam', 'Logitech', '2022-01-01', 'SN-CAM-001', true, [$electronics, $av]);
        // This item belongs to electronics only
        $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-LAP-001', true, [$electronics]);
        // This item belongs to av only
        $this->createEquipment('Projector', 'Epson', '2022-01-01', 'SN-PRJ-001', true, [$av]);

        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment?category='.$electronics->getId(), [], $token);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        // Webcam + Laptop are in electronics
        $this->assertSame(2, $data['total']);
        // Webcam has both categories in the response
        $webcam = array_values(array_filter($data['items'], static fn($i) => $i['name'] === 'Webcam'))[0] ?? null;
        $this->assertNotNull($webcam);
        $this->assertCount(2, $webcam['categories']);
    }

    public function testFilterByActiveFalseReturnsOnlyInactive(): void
    {
        $this->createEquipment('Active Item',   'A', '2022-01-01', 'SN-ACT-001', true);
        $this->createEquipment('Inactive Item', 'B', '2022-01-01', 'SN-INA-001', false);

        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment?active=0', [], $token);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame(1, $data['total']);
        $this->assertSame('Inactive Item', $data['items'][0]['name']);
    }

    public function testPaginationWithManyToManyJoinReturnsCorrectCount(): void
    {
        $cat1 = $this->createCategory('Cat A');
        $cat2 = $this->createCategory('Cat B');

        // Create 4 equipment items, some with multiple categories
        $this->createEquipment('E1', 'P', '2022-01-01', 'SN-E1', true, [$cat1, $cat2]);
        $this->createEquipment('E2', 'P', '2022-01-01', 'SN-E2', true, [$cat1]);
        $this->createEquipment('E3', 'P', '2022-01-01', 'SN-E3', true, [$cat2]);
        $this->createEquipment('E4', 'P', '2022-01-01', 'SN-E4', true);

        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/equipment?page=1&limit=2', [], $token);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        // Total should be 4 distinct equipment items
        $this->assertSame(4, $data['total']);
        // Page 1 with limit 2 should return exactly 2 items
        $this->assertCount(2, $data['items']);
    }
}
