<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Domain\Invoice\ValueObject\CustomerName;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CustomerNameTest extends TestCase
{
    public function testValidName(): void
    {
        $name = new CustomerName("John Doe");
        $this->assertSame("John Doe", $name->getValue());
    }

    public function testEmptyNameThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomerName("  ");
    }
}
