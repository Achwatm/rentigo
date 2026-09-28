<?php

declare(strict_types=1);

namespace App\Tests\Controller\User;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;

class MeControllerTest extends BaseApiTestCase
{
    public function testMeReturnsCurrentUser(): void
    {
        $this->createUser('user@example.com', 'secret123');
        $token = $this->getToken('user@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/me', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('user@example.com', $data['email']);
        $this->assertSame('ROLE_USER', $data['role']);
    }

    public function testMeRequiresAuth(): void
    {
        $this->jsonRequest('GET', '/api/me');

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
    }

    public function testManagerCanAccessMe(): void
    {
        $this->createUser('manager@example.com', 'secret123', UserRole::MANAGER);
        $token = $this->getToken('manager@example.com', 'secret123');

        $this->jsonRequest('GET', '/api/me', [], $token);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('ROLE_MANAGER', $data['role']);
    }
}
