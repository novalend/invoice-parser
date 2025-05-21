<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Domain\Invoice\Parser\CsvParser;
use PHPUnit\Framework\TestCase;

class CsvParserTest extends TestCase
{
    /**
     * @dataProvider provideInvalidCsvRows
     */
    public function testIgnoresInvalidRows(string $csv): void
    {
        $parser = new CsvParser();
        $result = $parser->parse($csv);

        $this->assertCount(0, $result);
    }

    public static function provideInvalidCsvRows(): array
    {
        return [
            'missing some fields' => ["100.00\tEUR"],
            'incomplete structure' => ["IncompleteRowOnlyTwoFields"],
            'empty columns' => ["\t\t\t"],
            'empty line' => [""],
        ];
    }

    /**
     * @dataProvider provideValidCsvRows
     */
    public function testParsesValidCsvData(string $csv, array $expected): void
    {
        $parser = new CsvParser();
        $result = $parser->parse($csv);

        $this->assertSame($expected, $result);
    }

    public static function provideValidCsvRows(): array
    {
        return [
            'single invoice' => [
                "100.00\tEUR\tJohn Doe\t2024-01-01",
                [
                    [
                        'name' => 'John Doe',
                        'montant' => '100.00',
                        'currency' => 'EUR'
                    ]
                ]
            ],
            'multiple invoices' => [
                <<<CSV
100.00\tEUR\tJohn Doe\t2024-01-01
250.50\tUSD\tJane Smith\t2024-01-02
CSV
                ,
                [
                    [
                        'name' => 'John Doe',
                        'montant' => '100.00',
                        'currency' => 'EUR'
                    ],
                    [
                        'name' => 'Jane Smith',
                        'montant' => '250.50',
                        'currency' => 'USD'
                    ]
                ]
            ]
        ];
    }

    public function testSupportsReturnsTrueForCsv(): void
    {
        $parser = new CsvParser();
        $this->assertTrue($parser->supports('csv'));
        $this->assertTrue($parser->supports('CSV'));
    }

    public function testSupportsReturnsFalseForOtherExtensions(): void
    {
        $parser = new CsvParser();
        $this->assertFalse($parser->supports('json'));
        $this->assertFalse($parser->supports('xml'));
    }
}
