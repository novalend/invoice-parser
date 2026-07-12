<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Import;

use App\Invoice\Import\InvoiceWriter;
use App\Invoice\Import\WriteMode;
use App\Invoice\Model\InvoiceData;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Proves the writer against a REAL PostgreSQL database (app_test). This is what
 * the mocked unit tests cannot do: it validates that the PG-specific
 * `UPDATE ... FROM (VALUES ...)` SQL is syntactically valid, that match-by-name
 * touches only the intended rows, and that a mid-transaction failure rolls back.
 *
 * Requires a database — skipped/failed without one. Run only these with:
 *   phpunit --group integration
 * or skip them with:
 *   phpunit --exclude-group integration
 */
#[Group('integration')]
final class InvoiceWriterIntegrationTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $em;
    private InvoiceWriter $writer;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->connection = $container->get('doctrine.dbal.default_connection');
        $this->em = $container->get(EntityManagerInterface::class);

        // Rebuild a clean `invoice` table from the entity metadata for each test.
        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->writer = new InvoiceWriter($this->connection);
    }

    protected function tearDown(): void
    {
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($this->em->getMetadataFactory()->getAllMetadata());

        parent::tearDown();
    }

    public function testInsertPersistsEveryRow(): void
    {
        $affected = $this->writer->write([
            new InvoiceData('Frank Green', 67043, 'EUR'),
            new InvoiceData('Jane Smith', 13587, 'USD'),
        ]);

        self::assertSame(2, $affected);

        $stored = $this->fetchAllByName();
        self::assertSame(
            [
                'Frank Green' => ['amount_cents' => 67043, 'currency' => 'EUR'],
                'Jane Smith' => ['amount_cents' => 13587, 'currency' => 'USD'],
            ],
            $stored,
        );
    }

    public function testInsertIsIdempotentOnDuplicateRows(): void
    {
        $rows = [
            new InvoiceData('Frank Green', 67043, 'EUR', '2025-02-03'),
            new InvoiceData('Jane Smith', 13587, 'USD', '2025-02-03'),
        ];

        $first = $this->writer->write($rows);
        self::assertSame(2, $first, 'first import inserts both rows');

        // Re-importing the exact same rows must insert nothing (ON CONFLICT).
        $second = $this->writer->write($rows);
        self::assertSame(0, $second, 'duplicates are skipped, not inserted again');

        self::assertSame(2, $this->countRows(), 'no duplicate rows in the table');
    }

    public function testUpdateTouchesOnlyMatchingRowsByName(): void
    {
        $this->seed([
            ['Frank Green', 100, 'EUR'],
            ['Jane Smith', 200, 'USD'],
        ]);

        // "Frank Green" matches an existing row; "Ghost" matches nothing.
        $affected = $this->writer->write([
            new InvoiceData('Frank Green', 99999, 'GBP'),
            new InvoiceData('Ghost', 55555, 'JPY'),
        ], WriteMode::Update);

        self::assertSame(1, $affected, 'only the matching row is updated');

        $stored = $this->fetchAllByName();
        self::assertSame(['amount_cents' => 99999, 'currency' => 'GBP'], $stored['Frank Green']);
        self::assertSame(['amount_cents' => 200, 'currency' => 'USD'], $stored['Jane Smith'], 'untouched');
        self::assertArrayNotHasKey('Ghost', $stored, 'update never inserts');
    }

    public function testFailedBatchRollsBackEverything(): void
    {
        // batchSize 1 => the first (valid) row is written in its own statement
        // before the second row overflows PG's int4 and aborts the transaction.
        $writer = new InvoiceWriter($this->connection, batchSize: 1);

        try {
            $writer->write([
                new InvoiceData('Frank Green', 100, 'EUR'),
                new InvoiceData('Overflow', \PHP_INT_MAX, 'EUR'),
            ]);
            self::fail('Expected the oversized amount to abort the transaction.');
        } catch (\Throwable) {
            // expected
        }

        self::assertSame([], $this->fetchAllByName(), 'the committed-looking first row must be rolled back');
    }

    /**
     * @param list<array{0: string, 1: int, 2: string}> $rows
     */
    private function seed(array $rows): void
    {
        foreach ($rows as [$name, $cents, $currency]) {
            $this->connection->insert('invoice', [
                'name' => $name,
                'amount_cents' => $cents,
                'currency' => $currency,
            ]);
        }
    }

    private function countRows(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM invoice');
    }

    /**
     * @return array<string, array{amount_cents: int, currency: string}>
     */
    private function fetchAllByName(): array
    {
        $result = [];
        foreach ($this->connection->fetchAllAssociative('SELECT name, amount_cents, currency FROM invoice') as $row) {
            $result[(string) $row['name']] = [
                'amount_cents' => (int) $row['amount_cents'],
                'currency' => (string) $row['currency'],
            ];
        }

        return $result;
    }
}
