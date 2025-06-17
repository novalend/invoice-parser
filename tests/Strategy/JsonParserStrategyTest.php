<?php

namespace App\Tests\Strategy;

use App\Exception\InvalidParsedContentException;
use App\Strategy\JsonParserStrategy;
use PHPUnit\Framework\TestCase;

class JsonParserStrategyTest extends TestCase {
    private JsonParserStrategy $strategy;

    protected function setUp(): void {
        $this->strategy = new JsonParserStrategy();
    }

    public function testStrategySupportsJson(): void {
        $this->assertTrue($this->strategy->supports('json'));
        $this->assertTrue($this->strategy->supports('JSON'));
        $this->assertFalse($this->strategy->supports('xml'));
    }

    public function testStrategyValidJson(): void
    {
        $content = json_encode([
            ['nom' => 'Hitema', 'montant' => 100.0, 'devise' => 'EUR'],
            ['nom' => 'Novalend', 'montant' => 50.5, 'devise' => 'USD']
        ]);

        $results = $this->strategy->parse($content);

        $this->assertCount(2, $results);
        $this->assertEquals('Hitema', $results[0]->name);
    }

    public function testStrategyInvalidJsonThrowsException(): void {
        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse('{not a json ...');
    }

    public function testStrategyWithMissingFieldsThrowsException(): void {

        $json = json_encode([['nom' => 'Hitema', 'montant' => 100.0]]);
        $this->expectException(InvalidParsedContentException::class);
        $this->strategy->parse($json);
    }

    // @TODO Vérifier la validation des valeurs possible - update de la strategy
}
