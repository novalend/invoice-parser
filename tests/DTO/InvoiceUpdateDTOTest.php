<?php

declare(strict_types=1);

namespace App\Tests\DTO;

use App\DTO\InvoiceUpdateDTO;
use PHPUnit\Framework\TestCase;

class InvoiceUpdateDTOTest extends TestCase
{
    public function testDtoCreation(): void
    {
        $dto = new InvoiceUpdateDTO('John Doe', 123.45, 'EUR');

        $this->assertSame('John Doe', $dto->name);
        $this->assertSame(123.45, $dto->amount);
        $this->assertSame('EUR', $dto->currency);
    }
}
