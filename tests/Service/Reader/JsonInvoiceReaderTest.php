<?php

declare(strict_types=1);

namespace App\Tests\Service\Reader;

use App\Entity\Invoice;
use App\Service\Reader\JsonInvoiceReader;
use PHPUnit\Framework\TestCase;

class JsonInvoiceReaderTest extends TestCase
{
    private const FIXTURE = 'data/invoices.json';

    public function testSupportsJsonFiles(): void
    {
        $reader = new JsonInvoiceReader();

        self::assertTrue($reader->supports(self::FIXTURE));
        self::assertFalse($reader->supports('data/invoices.csv'));
    }

    public function testReadsInvoicesFromFile(): void
    {
        $expected = json_decode(file_get_contents(self::FIXTURE), true);
        $reader = new JsonInvoiceReader();

        $invoices = iterator_to_array($reader->read(self::FIXTURE), false);

        self::assertContainsOnlyInstancesOf(Invoice::class, $invoices);
        self::assertCount(count($expected), $invoices);

        $first = $invoices[0];
        self::assertSame($expected[0]['nom'], $first->name);
        self::assertSame($expected[0]['montant'], $first->amount);
        self::assertSame($expected[0]['devise'], $first->currency);
    }
}
