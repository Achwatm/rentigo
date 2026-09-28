<?php

declare(strict_types=1);

namespace App\Tests\Controller\User;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class CategoryControllerTest extends BaseApiTestCase
{
    public function testListCategoriesUnauthenticated(): void
    {
        $this->jsonRequest('GET', '/api/categories');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    public function testUserCanListCategories(): void
    {
        $this->createCategory('Electronics');
        $this->createCategory('Furniture');
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/categories', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertCount(2, $data);
        $names = array_column($data, 'name');
        $this->assertContains('Electronics', $names);
        $this->assertContains('Furniture', $names);
    }

    public function testListCategoriesReturnsEmptyArrayWhenNoneExist(): void
    {
        $token = $this->createAuthenticatedClient(UserRole::USER);

        $this->jsonRequest('GET', '/api/categories', [], $token);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame([], $data);
    }
}
