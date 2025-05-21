<?php

declare(strict_types=1);

namespace App\Domain\Invoice\ValueObject;

use InvalidArgumentException;

final class Currency
{
    private const ALLOWED = ['EUR', 'USD', 'GBP','JPY'];

    private string $value;

    public function __construct(string $currency)
    {
        $currency = strtoupper(trim($currency));

        if (!in_array($currency, self::ALLOWED, true)) {
            throw new InvalidArgumentException("Unsupported currency: {$currency}");
        }

        $this->value = $currency;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
