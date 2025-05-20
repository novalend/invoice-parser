<?php

declare(strict_types=1);

namespace App\Domain\Invoice\ValueObject;

use InvalidArgumentException;

final class CustomerName
{
    private string $name;

    public function __construct(string $name)
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Customer name cannot be empty.');
        }

        $this->name = $name;
    }

    public function getValue(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
