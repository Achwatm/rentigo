<?php

declare(strict_types=1);

namespace App\Tests\Controller\Public;

use App\Tests\Api\BaseApiTestCase;

class RegisterControllerTest extends BaseApiTestCase
{
    public function testRegisterSuccess(): void
    {
        $this->jsonRequest('POST', '/api/register', ['email' => 'new@example.com', 'password' => 'secret123']);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('new@example.com', $data['email']);
        $this->assertSame('ROLE_USER', $data['role']);
    }

    public function testRegisterIgnoresRoleInPayload(): void
    {
        $this->jsonRequest('POST', '/api/register', [
            'email'    => 'attacker@example.com',
            'password' => 'secret123',
            'role'     => 'ROLE_ADMIN',
        ]);

        $this->assertSame(201, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        assert(is_array($data));
        $this->assertSame('ROLE_USER', $data['role']);
    }

    public function testRegisterMissingEmail(): void
    {
        $this->jsonRequest('POST', '/api/register', ['password' => 'secret123']);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testRegisterInvalidEmail(): void
    {
        $this->jsonRequest('POST', '/api/register', ['email' => 'not-an-email', 'password' => 'secret123']);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testRegisterPasswordTooShort(): void
    {
        $this->jsonRequest('POST', '/api/register', ['email' => 'user@example.com', 'password' => '12345']);

        $this->assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testRegisterDuplicateEmail(): void
    {
        $this->createUser('existing@example.com', 'secret123');

        $this->jsonRequest('POST', '/api/register', ['email' => 'existing@example.com', 'password' => 'newpass123']);

        $this->assertSame(409, $this->client->getResponse()->getStatusCode());
    }
}
