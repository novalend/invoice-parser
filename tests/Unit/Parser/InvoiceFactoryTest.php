<?php

declare(strict_types=1);

namespace App\Tests\Unit\Parser;

use App\Parser\Exception\InvalidInvoiceDataException;
use App\Parser\InvoiceFactory;
use PHPUnit\Framework\TestCase;

final class InvoiceFactoryTest extends TestCase
{
    /**
     * @dataProvider validAmountProvider
     */
    public function testItNormalizesAmounts(mixed $rawAmount, float $expected): void
    {
        $invoice = (new InvoiceFactory())->create($rawAmount, 'EUR', 'John Doe', 'ctx');

        self::assertSame($expected, $invoice->amount);
    }

    public static function validAmountProvider(): iterable
    {
        yield 'float' => [670.43, 670.43];
        yield 'int' => [72, 72.0];
        yield 'numeric string' => ['670.43', 670.43];
        yield 'decimal comma' => ['670,43', 670.43];
        yield 'thousands separator' => ['1 234.56', 1234.56];
        yield 'negative (credit note)' => ['-10.5', -10.5];
    }

    public function testItNormalizesNameAndCurrency(): void
    {
        $invoice = (new InvoiceFactory())->create(1, ' eur ', "  O'Brien ", 'ctx');

        self::assertSame("O'Brien", $invoice->name);
        self::assertSame('EUR', $invoice->currency);
        self::assertNull($invoice->id);
    }

    /**
     * @dataProvider invalidDataProvider
     */
    public function testItRejectsInvalidData(mixed $amount, mixed $currency, mixed $name, string $expectedMessage): void
    {
        $this->expectException(InvalidInvoiceDataException::class);
        $this->expectExceptionMessage('file.csv, line 3: '.$expectedMessage);

        (new InvoiceFactory())->create($amount, $currency, $name, 'file.csv, line 3');
    }

    public static function invalidDataProvider(): iterable
    {
        yield 'missing amount' => [null, 'EUR', 'John', 'invalid amount "null"'];
        yield 'non numeric amount' => ['abc', 'EUR', 'John', 'invalid amount "abc"'];
        yield 'amount with two decimal separators' => ['1.234,56', 'EUR', 'John', 'invalid amount "1.234,56"'];
        yield 'empty name' => [10, 'EUR', '   ', 'name is missing or empty'];
        yield 'missing name' => [10, 'EUR', null, 'name is missing or empty'];
        yield 'invalid currency' => [10, 'EURO', 'John', 'invalid currency "EURO"'];
        yield 'missing currency' => [10, null, 'John', 'invalid currency "null"'];
    }
}
