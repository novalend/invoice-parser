<?php

declare(strict_types=1);

namespace App\Invoice\Model;

/**
 * Immutable value object representing one parsed invoice row, decoupled from
 * both the source file format and the Doctrine entity.
 */
final readonly class InvoiceData
{
    public function __construct(
        public string $name,
        public int $amountCents,
        public string $currency,
        public ?string $date = null,
    ) {
    }
}
