<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250312121414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add invoice date and fix string length';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ADD date DATE NOT NULL');
        $this->addSql('ALTER TABLE invoice ALTER name TYPE VARCHAR(50)');
        $this->addSql('ALTER TABLE invoice ALTER currency TYPE VARCHAR(3)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE invoice DROP date');
        $this->addSql('ALTER TABLE invoice ALTER name TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE invoice ALTER currency TYPE VARCHAR(255)');
    }
}
