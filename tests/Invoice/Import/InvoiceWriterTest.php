<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Import;

use App\Invoice\Import\InvoiceWriter;
use App\Invoice\Import\WriteMode;
use App\Invoice\Model\InvoiceData;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Unit-level tests for the writer. The DB boundary is mocked, so these assert
 * the batching logic and the exact bind parameters produced for each statement
 * — NOT just that the SQL string looks right. Real SQL execution is proven in
 * {@see InvoiceWriterIntegrationTest}.
 */
final class InvoiceWriterTest extends TestCase
{
    public function testInsertBindsFlattenedRowParametersInOrder(): void
    {
        $sql = null;
        $params = null;

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeStatement')
            ->willReturnCallback(static function (string $s, array $p) use (&$sql, &$params): int {
                $sql = $s;
                $params = $p;

                return 2;
            });

        $affected = new InvoiceWriter($connection)->write([
            new InvoiceData('Frank Green', 67043, 'EUR'),
            new InvoiceData('Jane Smith', 13587, 'USD'),
        ]);

        self::assertSame(2, $affected);
        self::assertIsString($sql);
        self::assertStringContainsString(
            'INSERT INTO invoice (name, amount_cents, currency, invoice_date, created_at, updated_at) '
            .'VALUES (?, ?, ?, ?, NOW(), NOW()), (?, ?, ?, ?, NOW(), NOW())',
            $sql,
        );
        // Idempotent insert: duplicates on the identity tuple are skipped.
        self::assertStringContainsString(
            'ON CONFLICT (name, amount_cents, currency, invoice_date) DO NOTHING',
            $sql,
        );
        // Flattened as [name, cents, currency, date, ...] (no date here => null).
        self::assertSame(['Frank Green', 67043, 'EUR', null, 'Jane Smith', 13587, 'USD', null], $params);
    }

    public function testUpdateBuildsMatchByNameStatementWithTypeCastsOnFirstRow(): void
    {
        $sql = null;
        $params = null;

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeStatement')
            ->willReturnCallback(static function (string $s, array $p) use (&$sql, &$params): int {
                $sql = $s;
                $params = $p;

                return 1;
            });

        new InvoiceWriter($connection)->write(
            [new InvoiceData('Frank Green', 67043, 'EUR', '2025-02-03')],
            WriteMode::Update,
        );

        self::assertIsString($sql);
        self::assertStringContainsString('UPDATE invoice AS i', $sql);
        self::assertStringContainsString(
            'SET amount_cents = v.amount_cents, currency = v.currency, invoice_date = v.invoice_date, updated_at = NOW()',
            $sql,
        );
        self::assertStringContainsString('WHERE i.name = v.name', $sql);
        // First VALUES row carries explicit casts so PostgreSQL infers types.
        self::assertStringContainsString('(?::text, ?::integer, ?::text, ?::date)', $sql);
        self::assertSame(['Frank Green', 67043, 'EUR', '2025-02-03'], $params);
    }

    public function testChunksIntoBatchesOfExactSizeAndSumsAffected(): void
    {
        $batchParamCounts = [];

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->once())->method('commit');
        $connection->expects($this->exactly(3))
            ->method('executeStatement')
            ->willReturnCallback(static function (string $sql, array $params) use (&$batchParamCounts): int {
                $rowsInBatch = \count($params) / 4; // 4 bind params per row
                $batchParamCounts[] = (int) $rowsInBatch;

                return (int) $rowsInBatch;
            });

        $affected = new InvoiceWriter($connection, batchSize: 4)->write($this->rows(10));

        // 10 rows, batch size 4 => batches of 4, 4, 2.
        self::assertSame([4, 4, 2], $batchParamCounts);
        self::assertSame(10, $affected);
    }

    public function testBatchSizeIsClampedToAtLeastOne(): void
    {
        $calls = 0;

        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')
            ->willReturnCallback(static function () use (&$calls): int {
                ++$calls;

                return 1;
            });

        // batchSize 0 must clamp to 1 => one statement per row.
        new InvoiceWriter($connection, batchSize: 0)->write($this->rows(3));

        self::assertSame(3, $calls);
    }

    public function testRollsBackAndRethrowsOnFailure(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->never())->method('commit');
        $connection->expects($this->once())->method('rollBack');
        $connection->method('executeStatement')
            ->willThrowException(new \RuntimeException('boom'));

        $writer = new InvoiceWriter($connection);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');
        $writer->write($this->rows(3));
    }

    public function testEmptyInputCommitsWithoutStatements(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->once())->method('commit');
        $connection->expects($this->never())->method('executeStatement');

        self::assertSame(0, new InvoiceWriter($connection)->write([]));
    }

    /**
     * @return list<InvoiceData>
     */
    private function rows(int $n): array
    {
        $rows = [];
        for ($i = 1; $i <= $n; ++$i) {
            $rows[] = new InvoiceData("Name {$i}", $i * 100, 'EUR');
        }

        return $rows;
    }
}
