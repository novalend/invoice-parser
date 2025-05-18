<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\JsonInvoiceParser;
use PHPUnit\Framework\TestCase;

class JsonInvoiceParserTest extends TestCase
{
    public function testParseReturnsDTOs(): void
    {
        $parser = new JsonInvoiceParser();
        $dtos = $parser->parse('data/invoices.json');

        $this->assertCount(10, $dtos);
        $this->assertSame('John Doe', $dtos[1]->name);
    }
}
