<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Entity\Invoice;
use App\Parser\CsvInvoiceFileParser;
use App\Parser\InvoiceFactory;
use App\Parser\JsonInvoiceFileParser;
use PHPUnit\Framework\TestCase;

/**
 * Non-regression test on the sample files shipped with the project.
 */
final class SampleDataParsingTest extends TestCase
{
    private const DATA_DIR = __DIR__.'/../../../data';

    public function testJsonAndCsvSamplesProduceTheSameInvoices(): void
    {
        $factory = new InvoiceFactory();
        $fromJson = [...(new JsonInvoiceFileParser($factory))->parse(self::DATA_DIR.'/invoices.json')];
        $fromCsv = [...(new CsvInvoiceFileParser($factory))->parse(self::DATA_DIR.'/invoices.csv')];

        self::assertCount(10, $fromJson);
        self::assertEquals(new Invoice('Frank Green', 670.43, 'EUR'), $fromJson[0]);
        self::assertEquals(new Invoice('Alice Johnson', 450.61, 'EUR'), $fromJson[9]);
        self::assertEquals($fromJson, $fromCsv);
    }
}
