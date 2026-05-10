<?php

declare(strict_types=1);

namespace App\Tests\Service\Reader;

use App\Entity\Invoice;
use App\Service\Reader\CsvInvoiceReader;
use PHPUnit\Framework\TestCase;

class CsvInvoiceReaderTest extends TestCase
{
    private const FIXTURE = 'data/invoices.csv';

    public function testSupportsCsvFiles(): void
    {
        $reader = new CsvInvoiceReader();

        self::assertTrue($reader->supports(self::FIXTURE));
        self::assertFalse($reader->supports('data/invoices.json'));
    }

    public function testReadsInvoicesFromFile(): void
    {
        $lines = file(self::FIXTURE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $expectedFirst = str_getcsv($lines[0], "\t");
        $reader = new CsvInvoiceReader();

        $invoices = iterator_to_array($reader->read(self::FIXTURE), false);

        self::assertContainsOnlyInstancesOf(Invoice::class, $invoices);
        self::assertCount(count($lines), $invoices);

        $first = $invoices[0];
        self::assertSame((float) $expectedFirst[0], $first->amount);
        self::assertSame($expectedFirst[1], $first->currency);
        self::assertSame($expectedFirst[2], $first->name);
    }
}
