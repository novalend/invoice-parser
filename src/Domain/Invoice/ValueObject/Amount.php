<?php

declare(strict_types=1);

namespace App\Domain\Invoice\ValueObject;

use InvalidArgumentException;

final class Amount
{
    private float $value;

    public function __construct(float|string $value)
    {
        if (is_string($value)) {
            $value = floatval($value);
        }

        if ($value < 0) {
            throw new InvalidArgumentException('Amount must be greater than or equal to zero.');
        }

        $this->value = $value;
    }

    public function getValue(): float
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return (string)$this->value;
    }
}
