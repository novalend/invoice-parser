<?php

declare(strict_types=1);

namespace App\Service\Reader;

use App\Entity\Invoice;

class CsvInvoiceReader implements InvoiceReaderInterface
{
    private const SEPARATOR = "\t";

    public function supports(string $path): bool
    {
        return str_ends_with($path, '.csv');
    }

    public function read(string $path): iterable
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $columns = str_getcsv($line, self::SEPARATOR);
            $invoice = new Invoice();
            $invoice->amount = (float) $columns[0];
            $invoice->currency = $columns[1];
            $invoice->name = $columns[2];
            yield $invoice;
        }
    }
}
