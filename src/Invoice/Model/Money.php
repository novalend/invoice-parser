<?php

declare(strict_types=1);

namespace App\Invoice\Model;

/**
 * Money helpers. Amounts are stored as integer minor units ("cents") to avoid
 * the precision drift of binary floating point (e.g. 0.1 + 0.2 !== 0.3).
 */
final class Money
{
    /**
     * Convert a major-unit amount (e.g. 670.43) into integer minor units
     * (67043). Non-numeric input yields 0. Rounds to the nearest cent.
     */
    public static function toCents(mixed $amount): int
    {
        if (!is_numeric($amount)) {
            return 0;
        }

        return (int) round((float) $amount * 100);
    }

    /**
     * Convert integer minor units back to a major-unit amount (67043 => 670.43).
     */
    public static function toMajorUnit(int $cents): float
    {
        return $cents / 100;
    }
}
