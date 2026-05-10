<?php

declare(strict_types=1);

namespace App\Service\Reader;

use App\Entity\Invoice;

interface InvoiceReaderInterface
{
    public function supports(string $path): bool;

    /**
     * @return iterable<Invoice>
     */
    public function read(string $path): iterable;
}
