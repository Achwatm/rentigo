<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260928000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace roles JSON column with role enum column; add supervisor FK';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE "user" DROP COLUMN roles');
        $this->addSql('ALTER TABLE "user" ADD COLUMN role VARCHAR(50) NOT NULL DEFAULT \'ROLE_USER\'');
        $this->addSql('ALTER TABLE "user" ADD COLUMN supervisor_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD CONSTRAINT FK_8D93D649256D1A5D FOREIGN KEY (supervisor_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_8D93D649256D1A5D ON "user" (supervisor_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_8D93D649256D1A5D');
        $this->addSql('ALTER TABLE "user" DROP CONSTRAINT FK_8D93D649256D1A5D');
        $this->addSql('ALTER TABLE "user" DROP COLUMN supervisor_id');
        $this->addSql('ALTER TABLE "user" DROP COLUMN role');
        $this->addSql('ALTER TABLE "user" ADD COLUMN roles JSON NOT NULL DEFAULT \'[]\'');
    }
}
