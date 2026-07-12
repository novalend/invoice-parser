<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Import;

use App\Invoice\Import\InvoiceImporter;
use App\Invoice\Import\InvoiceWriter;
use App\Invoice\Import\Parser\CsvInvoiceParser;
use App\Invoice\Import\Parser\JsonInvoiceParser;
use App\Invoice\Import\WriteMode;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Exercises the importer with the REAL parsers over disposable fixture files
 * (not the shipped data/ files) so the assertions cover format routing and the
 * parsed values that reach the writer — not a hard-coded row count.
 */
final class InvoiceImporterTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        $this->tempFiles = [];
    }

    public function testJsonFileIsRoutedToJsonParserAndParsedValuesReachTheWriter(): void
    {
        $captured = [];
        $connection = $this->connectionCapturing($captured, returns: 2);

        $file = $this->writeFile('.json', json_encode([
            ['montant' => 670.43, 'devise' => 'EUR', 'nom' => 'Frank Green', 'date' => '2025-02-03'],
            ['montant' => 135.87, 'devise' => 'USD', 'nom' => 'Jane Smith', 'date' => '2025-02-03'],
        ], \JSON_THROW_ON_ERROR));

        $affected = $this->importer($connection)->import($file);

        self::assertSame(2, $affected);
        self::assertCount(1, $captured, 'two rows fit in one batch => one statement');
        self::assertStringContainsString('INSERT INTO invoice', $captured[0]['sql']);
        self::assertSame(
            ['Frank Green', 67043, 'EUR', '2025-02-03', 'Jane Smith', 13587, 'USD', '2025-02-03'],
            $captured[0]['params'],
        );
    }

    public function testCsvFileIsRoutedToCsvParser(): void
    {
        $captured = [];
        $connection = $this->connectionCapturing($captured, returns: 1);

        $file = $this->writeFile('.csv', "670.43\tEUR\tFrank Green\t2025-02-03\n");

        $this->importer($connection)->import($file);

        self::assertStringContainsString('INSERT INTO invoice', $captured[0]['sql']);
        self::assertSame(['Frank Green', 67043, 'EUR', '2025-02-03'], $captured[0]['params']);
    }

    public function testUpdateModeIssuesUpdateStatement(): void
    {
        $captured = [];
        $connection = $this->connectionCapturing($captured, returns: 1);

        $file = $this->writeFile('.json', json_encode([
            ['montant' => 670.43, 'devise' => 'EUR', 'nom' => 'Frank Green'],
        ], \JSON_THROW_ON_ERROR));

        $this->importer($connection)->import($file, WriteMode::Update);

        self::assertStringContainsString('UPDATE invoice AS i', $captured[0]['sql']);
    }

    public function testUnsupportedExtensionThrows(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('executeStatement');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/No parser supports/');
        $this->importer($connection)->import('data/invoices.xml');
    }

    private function importer(Connection $connection): InvoiceImporter
    {
        return new InvoiceImporter(
            [new JsonInvoiceParser(), new CsvInvoiceParser()],
            new InvoiceWriter($connection),
        );
    }

    /**
     * @param list<array{sql: string, params: array<int, mixed>}> $captured
     */
    private function connectionCapturing(array &$captured, int $returns): Connection
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')
            ->willReturnCallback(static function (string $sql, array $params) use (&$captured, $returns): int {
                $captured[] = ['sql' => $sql, 'params' => $params];

                return $returns;
            });

        return $connection;
    }

    private function writeFile(string $extension, string $contents): string
    {
        $file = sys_get_temp_dir().'/inv_'.uniqid('', true).$extension;
        file_put_contents($file, $contents);
        $this->tempFiles[] = $file;

        return $file;
    }
}
