<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Exception;

use RuntimeException;

final class InvoiceNotFoundException extends RuntimeException
{
    public function __construct(string $name)
    {
        parent::__construct("Invoice not found for customer: {$name}");
    }
}
