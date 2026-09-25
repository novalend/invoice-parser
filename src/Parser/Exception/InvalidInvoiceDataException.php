<?php

declare(strict_types=1);

namespace App\Parser\Exception;

final class InvalidInvoiceDataException extends InvoiceParsingException
{
    public static function create(string $context, string $reason): self
    {
        return new self(sprintf('%s: %s', $context, $reason));
    }
}
