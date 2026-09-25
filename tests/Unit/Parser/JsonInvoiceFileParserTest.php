<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Entity\Invoice;
use App\Parser\Exception\InvalidInvoiceDataException;
use App\Parser\Exception\InvoiceParsingException;
use App\Parser\InvoiceFactory;
use App\Parser\JsonInvoiceFileParser;
use PHPUnit\Framework\TestCase;

final class JsonInvoiceFileParserTest extends TestCase
{
    private JsonInvoiceFileParser $parser;

    /** @var string[] */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->parser = new JsonInvoiceFileParser(new InvoiceFactory());
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->tempFiles);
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
        yield 'json' => ['data/invoices.json', true];
        yield 'uppercase extension' => ['data/INVOICES.JSON', true];
        yield 'csv' => ['data/invoices.csv', false];
        yield '"json" in the name only' => ['data/invoices_json.csv', false];
    }

    public function testItParsesMinifiedJson(): void
    {
        $invoices = [...$this->parser->parse(__DIR__.'/../../Fixtures/invoices_minified.json')];

        self::assertEquals([
            new Invoice("O'Brien", 10.5, 'EUR'),
            new Invoice('Jane Smith', 1234.56, 'USD'),
        ], $invoices);
    }

    public function testItRejectsMalformedJson(): void
    {
        $this->expectException(InvoiceParsingException::class);
        $this->expectExceptionMessage('is not valid JSON');

        [...$this->parser->parse(__DIR__.'/../../Fixtures/invoices_malformed.json')];
    }

    public function testItRejectsJsonWhichIsNotAList(): void
    {
        $file = $this->createTempFile('{"montant": 1, "devise": "EUR", "nom": "John"}');

        $this->expectException(InvoiceParsingException::class);
        $this->expectExceptionMessage('must contain a JSON array of invoices');

        [...$this->parser->parse($file)];
    }

    public function testItRejectsInvalidRecordWithItsPosition(): void
    {
        $file = $this->createTempFile('[{"montant": 1, "devise": "EUR", "nom": "John"}, "not an object"]');

        $this->expectException(InvalidInvoiceDataException::class);
        $this->expectExceptionMessage('record #2: record must be an object');

        [...$this->parser->parse($file)];
    }

    public function testItRejectsUnreadableFile(): void
    {
        $this->expectException(InvoiceParsingException::class);
        $this->expectExceptionMessage('does not exist or is not readable');

        [...$this->parser->parse('/non/existent.json')];
    }

    private function createTempFile(string $content): string
    {
        $file = $this->tempFiles[] = tempnam(sys_get_temp_dir(), 'invoices');
        file_put_contents($file, $content);

        return $file;
    }
}
