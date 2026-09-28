<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Enum\UserRole;
use App\Tests\Api\BaseApiTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class CreateAdminCommandTest extends BaseApiTestCase
{
    private function runCommand(string $email, string $password): CommandTester
    {
        $application = new Application(static::$kernel);
        $command     = $application->find('app:create-admin');
        $tester      = new CommandTester($command);
        $tester->execute([
            '--email'    => $email,
            '--password' => $password,
        ]);

        return $tester;
    }

    public function testCreateAdminSuccess(): void
    {
        $tester = $this->runCommand('admin@example.com', 'secret123');

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('Admin user "admin@example.com" created successfully', $tester->getDisplay());
    }

    public function testCreateAdminFailsIfAdminAlreadyExists(): void
    {
        $this->createUser('existing@example.com', 'secret123', UserRole::ADMIN);

        $tester = $this->runCommand('admin2@example.com', 'secret123');

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('An admin user already exists', $tester->getDisplay());
    }

    public function testCreateAdminMissingEmail(): void
    {
        $application = new Application(static::$kernel);
        $command     = $application->find('app:create-admin');
        $tester      = new CommandTester($command);
        $tester->execute(['--password' => 'secret123']);

        $this->assertSame(1, $tester->getStatusCode());
    }

    public function testCreateAdminMissingPassword(): void
    {
        $application = new Application(static::$kernel);
        $command     = $application->find('app:create-admin');
        $tester      = new CommandTester($command);
        $tester->execute(['--email' => 'admin@example.com']);

        $this->assertSame(1, $tester->getStatusCode());
    }
}
