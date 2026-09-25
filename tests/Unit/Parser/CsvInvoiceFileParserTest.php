<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Entity\Invoice;
use App\Parser\CsvInvoiceFileParser;
use App\Parser\Exception\InvalidInvoiceDataException;
use App\Parser\Exception\InvoiceParsingException;
use App\Parser\InvoiceFactory;
use PHPUnit\Framework\TestCase;

final class CsvInvoiceFileParserTest extends TestCase
{
    private CsvInvoiceFileParser $parser;

    protected function setUp(): void
    {
        $this->parser = new CsvInvoiceFileParser(new InvoiceFactory());
    }

    /**
     * @dataProvider supportsProvider
     */
    public function testSupports(string $filePath, bool $expected): void
    {
        self::assertSame($expected, $this->parser->supports($filePath));
    }

    public static function supportsProvider(): iterable
    {
        yield 'csv' => ['data/invoices.csv', true];
        yield 'uppercase extension' => ['data/INVOICES.CSV', true];
        yield 'json' => ['data/invoices.json', false];
        yield '"csv" in the name only' => ['data/invoices_csv.json', false];
    }

    public function testItParsesRowsAndSkipsBlankLines(): void
    {
        $invoices = [...$this->parser->parse(__DIR__.'/../../Fixtures/invoices.csv')];

        self::assertEquals([
            new Invoice('John Doe', 12.5, 'EUR'),
            new Invoice("O'Brien", 7.0, 'GBP'),
        ], $invoices);
    }

    public function testItSupportsAnotherDelimiter(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'invoices');
        file_put_contents($file, "12,5;EUR;John Doe;2025-02-03\n");

        try {
            $invoices = [...(new CsvInvoiceFileParser(new InvoiceFactory(), ';'))->parse($file)];
        } finally {
            unlink($file);
        }

        self::assertEquals([new Invoice('John Doe', 12.5, 'EUR')], $invoices);
    }

    public function testItRejectsRowWithMissingColumnsWithItsLineNumber(): void
    {
        $this->expectException(InvalidInvoiceDataException::class);
        $this->expectExceptionMessage('line 2: expected at least 3 columns, got 2');

        [...$this->parser->parse(__DIR__.'/../../Fixtures/invoices_missing_column.csv')];
    }

    public function testItRejectsUnreadableFile(): void
    {
        $this->expectException(InvoiceParsingException::class);

        [...$this->parser->parse('/non/existent.csv')];
    }
}
