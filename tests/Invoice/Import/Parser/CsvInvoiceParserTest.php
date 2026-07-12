<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Import\Parser;

use App\Invoice\Import\Parser\CsvInvoiceParser;
use App\Invoice\Model\InvoiceData;
use PHPUnit\Framework\TestCase;

/**
 * Locks the tab-separated column order (amount, currency, name, date) and the
 * cents conversion — the two things most likely to silently break on real data.
 */
final class CsvInvoiceParserTest extends TestCase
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

    public function testSupportsCsvRegardlessOfCase(): void
    {
        $parser = new CsvInvoiceParser();

        self::assertTrue($parser->supports('data/invoices.csv'));
        self::assertTrue($parser->supports('/abs/INVOICES.CSV'));
        self::assertFalse($parser->supports('data/invoices.json'));
    }

    public function testParsesTabSeparatedColumnsInOrder(): void
    {
        // Column order: amount, currency, name, date.
        $file = $this->writeCsv([
            "670.43\tEUR\tFrank Green\t2025-02-03",
            "135.87\tUSD\tJane Smith\t2025-02-03",
        ]);

        $rows = $this->parse($file);

        self::assertCount(2, $rows);

        self::assertSame('Frank Green', $rows[0]->name);
        self::assertSame(67043, $rows[0]->amountCents);
        self::assertSame('EUR', $rows[0]->currency);
        self::assertSame('2025-02-03', $rows[0]->date);

        self::assertSame('Jane Smith', $rows[1]->name);
        self::assertSame(13587, $rows[1]->amountCents);
        self::assertSame('USD', $rows[1]->currency);
    }

    public function testSkipsEmptyLines(): void
    {
        $file = $this->writeCsv([
            "670.43\tEUR\tFrank Green\t2025-02-03",
            '',
            "135.87\tUSD\tJane Smith\t2025-02-03",
        ]);

        self::assertCount(2, $this->parse($file));
    }

    public function testMissingTrailingColumnsFallBackToDefaults(): void
    {
        // Only amount + currency present: no name, no date.
        $file = $this->writeCsv(["10.00\tEUR"]);

        $rows = $this->parse($file);

        self::assertCount(1, $rows);
        self::assertSame('', $rows[0]->name);
        self::assertSame(1000, $rows[0]->amountCents);
        self::assertSame('EUR', $rows[0]->currency);
        self::assertNull($rows[0]->date);
    }

    public function testNonNumericAmountBecomesZeroCents(): void
    {
        $file = $this->writeCsv(["oops\tEUR\tFrank Green\t2025-02-03"]);

        self::assertSame(0, $this->parse($file)[0]->amountCents);
    }

    public function testUnreadableFileThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Unable to read/');
        $this->parse('/does/not/exist.csv');
    }

    /**
     * @return list<InvoiceData>
     */
    private function parse(string $file): array
    {
        return iterator_to_array((new CsvInvoiceParser())->parse($file), false);
    }

    /**
     * @param list<string> $lines
     */
    private function writeCsv(array $lines): string
    {
        $file = sys_get_temp_dir() . '/inv_' . uniqid('', true) . '.csv';
        file_put_contents($file, implode("\n", $lines) . "\n");
        $this->tempFiles[] = $file;

        return $file;
    }
}
