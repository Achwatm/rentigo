<?php

declare(strict_types=1);

namespace App\Tests\Controller\Manager;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class CategoryManagementControllerTest extends BaseApiTestCase
{
    // --- 401 unauthenticated ---

    public function testCreateCategoryUnauthenticated(): void
    {
        $this->jsonRequest('POST', '/api/manager/categories', ['name' => 'Test']);

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    // --- Role access ---

    public function testEmployeeGetsForbiddenOnCategoryCreate(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::EMPLOYEE);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => 'Test'], $token);

        $this->assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    // --- Manager CRUD ---

    public function testManagerCanCreateCategory(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => 'Electronics'], $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('Electronics', $data['name']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testAdminCanCreateCategory(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::ADMIN);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => 'Admin Category'], $token);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
    }

    public function testManagerCanUpdateCategory(): void
    {
        $category = $this->createCategory('Old Name');
        $token    = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('PUT', '/api/manager/categories/'.$category->getId(), ['name' => 'New Name'], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('New Name', $data['name']);
    }

    public function testUpdateNonExistentCategoryReturns404(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('PUT', '/api/manager/categories/99999', ['name' => 'X'], $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testManagerCanDeleteCategoryWithoutRemovingEquipment(): void
    {
        $category  = $this->createCategory('Removable');
        $equipment = $this->createEquipment('Laptop', 'Dell', '2022-01-01', 'SN-RMV-001', true, [$category]);
        $token     = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('DELETE', '/api/manager/categories/'.$category->getId(), [], $token);

        $this->assertSame(204, $this->client->getResponse()->getStatusCode());

        // Equipment must still exist
        $userToken = $this->createAuthenticatedClient(UserRole::USER);
        $this->jsonRequest('GET', '/api/equipment/'.$equipment->getId(), [], $userToken);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        // Category relation is gone
        $this->assertCount(0, $data['categories']);
    }

    public function testDeleteNonExistentCategoryReturns404(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('DELETE', '/api/manager/categories/99999', [], $token);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // --- Validation ---

    public function testCreateCategoryWithEmptyNameReturns422(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => ''], $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateCategoryWithNameTooLongReturns422(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::MANAGER);

        $this->jsonRequest('POST', '/api/manager/categories', ['name' => str_repeat('a', 101)], $token);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }
}
