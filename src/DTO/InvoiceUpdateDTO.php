<?php

declare(strict_types=1);

namespace App\DTO;

class InvoiceUpdateDTO
{
    public function __construct(
        public readonly string $name,
        public readonly float $amount,
        public readonly string $currency
    ) {}

    /**
     * @param array{name: string, amount: float, currency: string} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            amount: (float) $data['amount'],
            currency: $data['currency']
        );
    }
}
