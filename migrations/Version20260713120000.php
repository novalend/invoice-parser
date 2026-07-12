<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add invoice_date + created_at/updated_at, and a unique identity index that
 * makes imports idempotent (a duplicate row is skipped by ON CONFLICT).
 */
final class Version20260713120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add invoice_date, created_at, updated_at and the unique identity index on invoice.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ADD invoice_date DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE invoice ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_invoice_identity ON invoice (name, amount_cents, currency, invoice_date)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_invoice_identity');
        $this->addSql('ALTER TABLE invoice DROP invoice_date');
        $this->addSql('ALTER TABLE invoice DROP created_at');
        $this->addSql('ALTER TABLE invoice DROP updated_at');
    }
}
