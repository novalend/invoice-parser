<?php

declare(strict_types=1);

namespace App\Tests;

use App\Application\Handler\UpdateInvoiceAmountHandler;
use App\Domain\Invoice\Parser\ParserFactory;
use App\Service\InvoiceParser;
use PHPUnit\Framework\TestCase;

class InvoiceParserTest extends TestCase
{
    public function testParseJsonDelegatesToHandler(): void
    {
        $factory = $this->createMock(ParserFactory::class);
        $handler = $this->createMock(UpdateInvoiceAmountHandler::class);

        $parserMock = $this->getMockBuilder(\App\Domain\Invoice\Parser\InvoiceFileParserInterface::class)
            ->getMock();

        $parserMock->method('parse')->willReturn([
            ['name' => 'Client A', 'montant' => 100.0, 'currency' => 'EUR'],
            ['name' => 'Client B', 'montant' => 150.0, 'currency' => 'USD'],
        ]);

        $factory->method('getParserFor')->willReturn($parserMock);

        // Expect 2 calls
        $handler->expects($this->exactly(2))->method('__invoke');

        $invoiceParser = new InvoiceParser($factory, $handler);

        $invoiceParser->parse('data/invoices.json');
    }
}
