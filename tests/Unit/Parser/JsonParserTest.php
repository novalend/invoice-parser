<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Domain\Invoice\Parser\JsonParser;
use PHPUnit\Framework\TestCase;

class JsonParserTest extends TestCase
{
    public function testJsonParserParsesValidData(): void
    {
        $json = json_encode([
            ['montant' => 100.5, 'devise' => 'eur', 'nom' => 'John Doe'],
            ['montant' => 250, 'devise' => 'usd', 'nom' => 'Jane Smith'],
        ]);

        $parser = new JsonParser();
        $result = $parser->parse($json);

        $this->assertCount(2, $result);
        $this->assertSame('John Doe', $result[0]['name']);
        $this->assertSame('EUR', $result[0]['currency']);
        $this->assertSame(100.5, $result[0]['montant']);
    }

    public function testJsonParserIgnoresInvalidEntries(): void
    {
        $json = json_encode([
            ['devise' => 'EUR'],
            ['montant' => 50, 'nom' => 'Incomplete'],
        ]);

        $parser = new JsonParser();
        $result = $parser->parse($json);

        $this->assertCount(0, $result);
    }

    public function testJsonParserThrowsOnInvalidJson(): void
    {
        $this->expectException(\JsonException::class);
        $this->expectExceptionMessage('Syntax error');

        $parser = new JsonParser();
        $parser->parse('invalid json');
    }
}
