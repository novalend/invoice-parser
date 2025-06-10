<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250609194121 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change invoice ID column to GENERATED ALWAYS AS IDENTITY';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ALTER COLUMN id DROP DEFAULT;');
        $this->addSql('ALTER TABLE invoice ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY;');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ALTER COLUMN id DROP IDENTITY IF EXISTS;');
    }
}
