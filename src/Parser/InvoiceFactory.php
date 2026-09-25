<?php

declare(strict_types=1);

namespace App\Parser;

use App\Entity\Invoice;
use App\Parser\Exception\InvalidInvoiceDataException;

/**
 * Validates and normalizes raw values extracted by the parsers, whatever the source format.
 */
class InvoiceFactory
{
    /**
     * @param string $context human readable location of the record, used in error messages
     *
     * @throws InvalidInvoiceDataException
     */
    public function create(mixed $amount, mixed $currency, mixed $name, string $context): Invoice
    {
        return new Invoice(
            $this->normalizeName($name, $context),
            $this->normalizeAmount($amount, $context),
            $this->normalizeCurrency($currency, $context),
        );
    }

    private function normalizeName(mixed $name, string $context): string
    {
        $name = is_string($name) ? trim($name) : '';
        if ('' === $name) {
            throw InvalidInvoiceDataException::create($context, 'name is missing or empty');
        }

        return $name;
    }

    private function normalizeAmount(mixed $amount, string $context): float
    {
        if (is_int($amount) || is_float($amount)) {
            return (float) $amount;
        }

        if (is_string($amount)) {
            // Tolerates thousands separators ("1 234.56") and decimal commas ("1234,56").
            $normalized = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($amount));
            if (1 === preg_match('/^-?\d+(\.\d+)?$/', $normalized)) {
                return (float) $normalized;
            }
        }

        throw InvalidInvoiceDataException::create($context, sprintf('invalid amount "%s"', is_string($amount) ? $amount : get_debug_type($amount)));
    }

    private function normalizeCurrency(mixed $currency, string $context): string
    {
        $normalized = is_string($currency) ? strtoupper(trim($currency)) : '';
        if (1 !== preg_match('/^[A-Z]{3}$/', $normalized)) {
            throw InvalidInvoiceDataException::create($context, sprintf('invalid currency "%s"', is_string($currency) ? $currency : get_debug_type($currency)));
        }

        return $normalized;
    }
}
