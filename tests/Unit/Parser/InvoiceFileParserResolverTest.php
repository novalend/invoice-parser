<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Parser\CsvInvoiceFileParser;
use App\Parser\Exception\UnsupportedFileException;
use App\Parser\InvoiceFactory;
use App\Parser\InvoiceFileParserResolver;
use App\Parser\JsonInvoiceFileParser;
use PHPUnit\Framework\TestCase;

final class InvoiceFileParserResolverTest extends TestCase
{
    private InvoiceFileParserResolver $resolver;

    protected function setUp(): void
    {
        $factory = new InvoiceFactory();
        $this->resolver = new InvoiceFileParserResolver([
            new JsonInvoiceFileParser($factory),
            new CsvInvoiceFileParser($factory),
        ]);
    }

    public function testItResolvesTheParserSupportingTheFile(): void
    {
        self::assertInstanceOf(JsonInvoiceFileParser::class, $this->resolver->resolve('invoices.json'));
        self::assertInstanceOf(CsvInvoiceFileParser::class, $this->resolver->resolve('invoices_json.csv'));
    }

    public function testItThrowsWhenNoParserSupportsTheFile(): void
    {
        $this->expectException(UnsupportedFileException::class);
        $this->expectExceptionMessage('No parser supports the file "invoices.xlsx"');

        $this->resolver->resolve('invoices.xlsx');
    }
}
