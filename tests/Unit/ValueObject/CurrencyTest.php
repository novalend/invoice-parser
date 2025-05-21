<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Domain\Invoice\ValueObject\Currency;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CurrencyTest extends TestCase
{
    public function testValidCurrency(): void
    {
        $currency = new Currency("eur");
        $this->assertSame("EUR", $currency->getValue());
    }

    public function testInvalidCurrencyThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Currency("EUROPE");
    }
}
