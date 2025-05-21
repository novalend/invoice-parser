<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Domain\Invoice\ValueObject\Amount;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AmountTest extends TestCase
{
    public function testValidAmount(): void
    {
        $amount = new Amount(100.0);
        $this->assertSame(100.0, $amount->getValue());
    }

    public function testStringAmount(): void
    {
        $amount = new Amount("150.5");
        $this->assertSame(150.5, $amount->getValue());
    }

    public function testNegativeAmountThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Amount(-10);
    }
}
