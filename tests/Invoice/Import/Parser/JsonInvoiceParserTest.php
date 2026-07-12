<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Import\Parser;

use App\Invoice\Import\Parser\JsonInvoiceParser;
use App\Invoice\Model\InvoiceData;
use PHPUnit\Framework\TestCase;

/**
 * Asserts the parsed VALUES (French-key mapping + cents conversion + error
 * paths), not just row counts — a parser that returned the right number of
 * wrong rows must fail here.
 */
final class JsonInvoiceParserTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        $this->tempFiles = [];
    }

    public function testSupportsJsonRegardlessOfCase(): void
    {
        $parser = new JsonInvoiceParser();

        self::assertTrue($parser->supports('data/invoices.json'));
        self::assertTrue($parser->supports('/abs/INVOICES.JSON'));
        self::assertFalse($parser->supports('data/invoices.csv'));
        self::assertFalse($parser->supports('data/invoices.xml'));
    }

    public function testMapsFrenchKeysAndConvertsAmountToCents(): void
    {
        $file = $this->writeJson([
            ['montant' => 670.43, 'devise' => 'EUR', 'nom' => 'Frank Green', 'date' => '2025-02-03'],
            ['montant' => 135.87, 'devise' => 'USD', 'nom' => 'Jane Smith', 'date' => '2025-02-03'],
        ]);

        $rows = $this->parse($file);

        self::assertCount(2, $rows);

        self::assertSame('Frank Green', $rows[0]->name);
        self::assertSame(67043, $rows[0]->amountCents);
        self::assertSame('EUR', $rows[0]->currency);
        self::assertSame('2025-02-03', $rows[0]->date);

        self::assertSame('Jane Smith', $rows[1]->name);
        self::assertSame(13587, $rows[1]->amountCents);
        self::assertSame('USD', $rows[1]->currency);
    }

    public function testMissingKeysFallBackToSafeDefaults(): void
    {
        $file = $this->writeJson([
            ['montant' => 'not-a-number'], // missing nom/devise/date, bad amount
        ]);

        $rows = $this->parse($file);

        self::assertCount(1, $rows);
        self::assertSame('', $rows[0]->name);
        self::assertSame(0, $rows[0]->amountCents);
        self::assertSame('', $rows[0]->currency);
        self::assertNull($rows[0]->date);
    }

    public function testEmptyArrayYieldsNoRows(): void
    {
        self::assertSame([], $this->parse($this->writeJson([])));
    }

    public function testMalformedJsonThrows(): void
    {
        $file = $this->writeRaw('.json', '{ this is not json ]');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Invalid JSON/');
        $this->parse($file);
    }

    public function testUnreadableFileThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Unable to read/');
        $this->parse('/does/not/exist.json');
    }

    /**
     * @return list<InvoiceData>
     */
    private function parse(string $file): array
    {
        return iterator_to_array((new JsonInvoiceParser())->parse($file), false);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function writeJson(array $rows): string
    {
        return $this->writeRaw('.json', json_encode($rows, \JSON_THROW_ON_ERROR));
    }

    private function writeRaw(string $extension, string $contents): string
    {
        $file = sys_get_temp_dir() . '/inv_' . uniqid('', true) . $extension;
        file_put_contents($file, $contents);
        $this->tempFiles[] = $file;

        return $file;
    }
}
