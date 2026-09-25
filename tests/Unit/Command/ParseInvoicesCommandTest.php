<?php

declare(strict_types=1);

namespace App\Tests\Unit\Command;

use App\Command\ParseInvoicesCommand;
use App\Entity\Invoice;
use App\Parser\CsvInvoiceFileParser;
use App\Parser\InvoiceFactory;
use App\Parser\InvoiceFileParserResolver;
use App\Parser\JsonInvoiceFileParser;
use App\Service\InvoiceUpdater;
use App\Service\InvoiceUpdateReport;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ParseInvoicesCommandTest extends TestCase
{
    private const PROJECT_DIR = __DIR__.'/../../..';
    private const FIXTURES_DIR = __DIR__.'/../../Fixtures';

    private InvoiceUpdater&MockObject $updater;
    private CommandTester $tester;

    protected function setUp(): void
    {
        $factory = new InvoiceFactory();
        $resolver = new InvoiceFileParserResolver([new JsonInvoiceFileParser($factory), new CsvInvoiceFileParser($factory)]);
        $this->updater = $this->createMock(InvoiceUpdater::class);

        $this->tester = new CommandTester(new ParseInvoicesCommand($resolver, $this->updater, self::PROJECT_DIR));
    }

    public function testItParsesTheDefaultFilesAndUpdatesInvoices(): void
    {
        $this->updater->expects(self::exactly(2))
            ->method('update')
            ->with(self::callback(static fn (array $invoices): bool => 10 === count($invoices) && $invoices[0] instanceof Invoice))
            ->willReturnOnConsecutiveCalls(new InvoiceUpdateReport(10, []), new InvoiceUpdateReport(9, ['Hannah Blue']));

        $exitCode = $this->tester->execute([]);

        self::assertSame(Command::SUCCESS, $exitCode);
        $display = $this->getDisplay();
        self::assertStringContainsString('10 invoice(s) parsed, 10 updated.', $display);
        self::assertStringContainsString('10 invoice(s) parsed, 9 updated.', $display);
        self::assertStringContainsString('No stored invoice found for: Hannah Blue', $display);
    }

    public function testAnInvalidFileIsReportedWithoutPreventingTheOthersFromBeingProcessed(): void
    {
        $this->updater->expects(self::once())->method('update')->willReturn(new InvoiceUpdateReport(2, []));

        $exitCode = $this->tester->execute(['files' => [
            self::FIXTURES_DIR.'/invoices.xlsx',
            self::FIXTURES_DIR.'/invoices_missing_column.csv',
            self::FIXTURES_DIR.'/invoices.csv',
        ]]);

        self::assertSame(Command::FAILURE, $exitCode);
        $display = $this->getDisplay();
        self::assertStringContainsString('No parser supports the file', $display);
        self::assertStringContainsString('expected at least 3 columns', $display);
        self::assertStringContainsString('2 invoice(s) parsed, 2 updated.', $display);
    }

    /**
     * Collapses whitespace: SymfonyStyle wraps long messages according to the terminal width.
     */
    private function getDisplay(): string
    {
        return preg_replace('/\s+/', ' ', $this->tester->getDisplay());
    }
}
