<?php

namespace App\Tests\Strategy;

use App\Exception\InvalidParsedContentException;
use App\Strategy\CsvParserStrategy;
use PHPUnit\Framework\TestCase;

class CsvParserStrategyTest extends TestCase
{
    private CsvParserStrategy $strategy;

    protected function setUp(): void {
        $this->strategy = new CsvParserStrategy();
    }

    public function testSupportsCsv(): void {
        $this->assertTrue($this->strategy->supports('csv'));
        $this->assertTrue($this->strategy->supports('CSV'));
        $this->assertFalse($this->strategy->supports('xml'));
    }

    public function testStrategyValidCsv(): void
    {
        $csv = "100.0\tEUR\tHitema" . PHP_EOL .
            "50.5\tUSD\tNovalend";

        $results = $this->strategy->parse($csv);

        $this->assertCount(2, $results);
        $this->assertEquals('Hitema', $results[0]->name);
        $this->assertEquals(100.0, $results[0]->amount);
        $this->assertEquals('EUR', $results[0]->currency);
    }

    public function testStrategyWithInvalidStringContentThrowsException(): void {
        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse(['not a string']);
    }

    public function testStrategyWithMissingFieldsThrowsException(): void {
        $csv = "100.0\tEUR";

        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse($csv);
    }

    public function testStrategyWithInvalidAmountThrowsException(): void {
        $csv = "NaN\tEUR\tHitema";

        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse($csv);
    }

    public function testStrategyWithEmptyFieldsThrowsException(): void {
        $csv = "100.0\t\tHitema";

        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse($csv);
    }
}
