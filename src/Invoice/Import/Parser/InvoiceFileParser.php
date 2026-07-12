<?php

declare(strict_types=1);

namespace App\Invoice\Import\Parser;

use App\Invoice\Model\InvoiceData;

/**
 * A format-specific reader that turns an invoice file into InvoiceData objects.
 *
 * Implementations are auto-tagged (see config/services.yaml) and collected by
 * {@see \App\Invoice\Import\InvoiceImporter}, which delegates to the first one
 * whose {@see supports()} returns true.
 */
interface InvoiceFileParser
{
    public function supports(string $filePath): bool;

    /**
     * @return iterable<InvoiceData>
     *
     * @throws \RuntimeException when the file cannot be read or decoded
     */
    public function parse(string $filePath): iterable;
}
