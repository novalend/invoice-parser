<?php

declare(strict_types=1);

namespace App\Tests\Invoice\Model;

use App\Invoice\Model\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Money is the one place a rounding or type bug silently corrupts every amount
 * in the database, so it is exercised directly against expected values.
 */
final class MoneyTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, int}>
     */
    public static function toCentsProvider(): iterable
    {
        yield 'float major unit'      => [670.43, 67043];
        yield 'whole float'           => [100.0, 10000];
        yield 'integer'               => [100, 10000];
        yield 'numeric string'        => ['12.5', 1250];
        yield 'rounds half up'        => [12.999, 1300];
        yield 'rounds down'           => [12.994, 1299];
        yield 'negative amount'       => [-5.5, -550];
        yield 'zero'                  => [0, 0];
        yield 'non-numeric string'    => ['abc', 0];
        yield 'null'                  => [null, 0];
        yield 'empty string'          => ['', 0];
        yield 'bool is not numeric'   => [true, 0];
    }

    #[DataProvider('toCentsProvider')]
    public function testToCents(mixed $input, int $expected): void
    {
        self::assertSame($expected, Money::toCents($input));
    }

    public function testToMajorUnit(): void
    {
        self::assertSame(670.43, Money::toMajorUnit(67043));
        self::assertSame(0.0, Money::toMajorUnit(0));
        self::assertSame(-5.5, Money::toMajorUnit(-550));
    }

    public function testCentsRoundTripIsStable(): void
    {
        foreach ([670.43, 0.01, 999999.99, 12.34] as $amount) {
            $cents = Money::toCents($amount);
            self::assertSame($amount, Money::toMajorUnit($cents));
        }
    }
}
