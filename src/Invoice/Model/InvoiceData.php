<?php

declare(strict_types=1);

namespace App\Invoice\Model;

/**
 * Immutable value object representing one parsed invoice row, decoupled from
 * both the source file format and the Doctrine entity.
 *
 * `date` is normalized: a blank or whitespace-only value becomes null so it is
 * never bound to a PostgreSQL `date` column as an invalid empty string.
 */
final readonly class InvoiceData
{
    public ?string $date;

    public function __construct(
        public string $name,
        public int $amountCents,
        public string $currency,
        ?string $date = null,
    ) {
        $date = null !== $date ? trim($date) : null;
        $this->date = '' === $date ? null : $date;
    }
}
