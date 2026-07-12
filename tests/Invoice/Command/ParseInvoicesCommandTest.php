<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Command;

use App\Invoice\Command\ParseInvoicesCommand;
use App\Invoice\Import\InvoiceImporter;
use App\Invoice\Import\InvoiceWriter;
use App\Invoice\Import\Parser\CsvInvoiceParser;
use App\Invoice\Import\Parser\JsonInvoiceParser;
use App\Invoice\Import\WriteMode;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Functional test of the only entry point to the product. The DB boundary is
 * mocked (via the Connection), everything above it is real: option parsing,
 * exit codes, path resolution and error handling.
 */
final class ParseInvoicesCommandTest extends TestCase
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

    public function testInvalidModeReturnsInvalidExitCodeWithoutImporting(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('executeStatement');

        $tester = $this->tester($connection);
        $exit = $tester->execute(['files' => ['whatever.json'], '--mode' => 'nonsense']);

        self::assertSame(Command::INVALID, $exit);
        self::assertStringContainsString('Invalid mode "nonsense"', $this->normalize($tester->getDisplay()));
    }

    public function testSuccessfulInsertReportsCountAndSucceeds(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')->willReturn(2);

        $file = $this->writeFile('.json', json_encode([
            ['montant' => 670.43, 'devise' => 'EUR', 'nom' => 'Frank Green'],
            ['montant' => 135.87, 'devise' => 'USD', 'nom' => 'Jane Smith'],
        ], \JSON_THROW_ON_ERROR));

        $tester = $this->tester($connection);
        $exit = $tester->execute(['files' => [$file]]);

        self::assertSame(Command::SUCCESS, $exit);
        self::assertStringContainsString('Inserted 2 invoice(s)', $this->normalize($tester->getDisplay()));
    }

    public function testUpdateModeIssuesUpdateAndReportsUpdatedVerb(): void
    {
        $sql = null;
        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')
            ->willReturnCallback(function (string $s) use (&$sql): int {
                $sql = $s;

                return 1;
            });

        $file = $this->writeFile('.json', json_encode([
            ['montant' => 670.43, 'devise' => 'EUR', 'nom' => 'Frank Green'],
        ], \JSON_THROW_ON_ERROR));

        $tester = $this->tester($connection);
        $exit = $tester->execute(['files' => [$file], '--mode' => 'update']);

        self::assertSame(Command::SUCCESS, $exit);
        self::assertStringContainsString('Updated 1 invoice(s)', $this->normalize($tester->getDisplay()));
        self::assertStringContainsString('UPDATE invoice AS i', (string) $sql);
    }

    public function testImportFailureReturnsFailureExitCode(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('beginTransaction')
            ->willThrowException(new \RuntimeException('db down'));

        $file = $this->writeFile('.json', json_encode([
            ['montant' => 1, 'devise' => 'EUR', 'nom' => 'X'],
        ], \JSON_THROW_ON_ERROR));

        $tester = $this->tester($connection);
        $exit = $tester->execute(['files' => [$file]]);

        self::assertSame(Command::FAILURE, $exit);
        self::assertStringContainsString('db down', $this->normalize($tester->getDisplay()));
    }

    public function testUnsupportedFileReportsFailure(): void
    {
        $connection = $this->createMock(Connection::class);

        $file = $this->writeFile('.xml', '<invoices/>');

        $tester = $this->tester($connection);
        $exit = $tester->execute(['files' => [$file]]);

        self::assertSame(Command::FAILURE, $exit);
        self::assertStringContainsString('No parser supports', $this->normalize($tester->getDisplay()));
    }

    /**
     * SymfonyStyle hard-wraps error blocks; collapse whitespace before matching.
     */
    private function normalize(string $display): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $display));
    }

    private function tester(Connection $connection): CommandTester
    {
        $importer = new InvoiceImporter(
            [new JsonInvoiceParser(), new CsvInvoiceParser()],
            new InvoiceWriter($connection),
        );

        // Absolute temp paths => resolvePath() passes them through unchanged,
        // so projectDir is irrelevant here.
        $command = new ParseInvoicesCommand($importer, sys_get_temp_dir());

        return new CommandTester($command);
    }

    private function writeFile(string $extension, string $contents): string
    {
        $file = sys_get_temp_dir() . '/inv_' . uniqid('', true) . $extension;
        file_put_contents($file, $contents);
        $this->tempFiles[] = $file;

        return $file;
    }
}
