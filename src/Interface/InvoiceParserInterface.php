<?php

namespace App\Interface;

use App\DTO\InvoiceUpdateDTO;

interface InvoiceParserInterface
{
    /**
     * @return InvoiceUpdateDTO[] list of invoices
     */
    public function parse(string $filePath): array;
}
