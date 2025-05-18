<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\CsvInvoiceParser;
use PHPUnit\Framework\TestCase;

class CsvInvoiceParserTest extends TestCase
{
    public function testParseReturnsDTOs(): void
    {
        $parser = new CsvInvoiceParser();
        $dtos = $parser->parse('data/invoices.csv');

        $this->assertCount(10, $dtos);
        $this->assertSame('Frank Green', $dtos[0]->name);
    }
}
