<?php

declare(strict_types=1);

namespace App\Service\Reader;

use App\Entity\Invoice;

class JsonInvoiceReader implements InvoiceReaderInterface
{
    public function supports(string $path): bool
    {
        return str_ends_with($path, '.json');
    }

    public function read(string $path): iterable
    {
        $rows = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            $invoice = new Invoice();
            $invoice->name = $row['nom'];
            $invoice->amount = (float) $row['montant'];
            $invoice->currency = $row['devise'];
            yield $invoice;
        }
    }
}
