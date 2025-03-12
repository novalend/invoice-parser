<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Invoice;
use App\Service\InvoiceParser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InvoiceParserTest extends KernelTestCase
{
    public function testFileNotFound(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File "notFound.json" not found');

        (new InvoiceParser())->parse('notFound.json');
    }

    public function testEmptyFileCsv(): void
    {
        $invoices = (new InvoiceParser())->parse('tests/Service/data/emptyFile.csv');

        $this->assertEquals([], $invoices);
    }

    public function testParseJson(): void
    {
        $expectedInvoice1 = (new Invoice())
            ->setAmount(670.43)
            ->setCurrency('EUR')
            ->setDate(new \DateTime('2025-02-03'))
            ->setName('Frank Green')
        ;

        $expectedInvoice2 = (new Invoice())
            ->setAmount(852.38)
            ->setCurrency('USD')
            ->setDate(new \DateTime('2025-02-04'))
            ->setName('John Doe')
        ;

        $expected = [$expectedInvoice1, $expectedInvoice2];

        $invoices = (new InvoiceParser())->parse('tests/Service/data/invoices.json');

        $this->assertEquals($expected, $invoices);
    }

    public function testParseCsv(): void
    {
        $expectedInvoice1 = (new Invoice())
            ->setAmount(670.43)
            ->setCurrency('EUR')
            ->setDate(new \DateTime('2025-02-03'))
            ->setName('Frank Green')
        ;

        $expectedInvoice2 = (new Invoice())
            ->setAmount(852.38)
            ->setCurrency('USD')
            ->setDate(new \DateTime('2025-02-04'))
            ->setName('John Doe')
        ;

        $expected = [$expectedInvoice1, $expectedInvoice2];

        $invoices = (new InvoiceParser())->parse('tests/Service/data/invoices.csv');

        $this->assertEquals($expected, $invoices);
    }
}
