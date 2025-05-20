<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

class CsvParser implements InvoiceFileParserInterface
{
    public function parse(string $content): array
    {
        $rows = array_map(fn($line) => str_getcsv($line, "\t"), explode(PHP_EOL, $content));
        $invoices = [];

        foreach ($rows as $row) {
            if (count($row) >= 2) {
                $invoices[] = ['name' => trim($row[0]), 'amount' => trim($row[1])];
            }
        }

        return $invoices;
    }

    public function supports(string $extension): bool
    {
        return strtolower($extension) === 'csv';
    }
}
