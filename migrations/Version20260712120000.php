<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Store money as integer minor units: replace invoice.amount (DOUBLE PRECISION)
 * with invoice.amount_cents (INT), converting existing values (amount * 100).
 */
final class Version20260712120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convert invoice.amount (float) to invoice.amount_cents (integer minor units).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ADD amount_cents INT');
        $this->addSql('UPDATE invoice SET amount_cents = CAST(ROUND(amount * 100) AS INT)');
        $this->addSql('ALTER TABLE invoice ALTER amount_cents SET NOT NULL');
        $this->addSql('ALTER TABLE invoice DROP amount');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ADD amount DOUBLE PRECISION');
        $this->addSql('UPDATE invoice SET amount = amount_cents / 100.0');
        $this->addSql('ALTER TABLE invoice ALTER amount SET NOT NULL');
        $this->addSql('ALTER TABLE invoice DROP amount_cents');
    }
}
