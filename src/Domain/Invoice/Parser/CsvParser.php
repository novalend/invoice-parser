<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

class CsvParser implements InvoiceFileParserInterface
{
    public function parse(string $content): array
    {
        $lines = explode(PHP_EOL, trim($content));
        $invoices = [];

        foreach ($lines as $line) {
            $columns = str_getcsv($line, "\t");

            if (count($columns) >= 3) {
                [$amount, $currency, $name] = $columns;
                $invoices[] = [
                    'name' => trim($name),
                    'montant' => trim($amount),
                    'currency' => strtoupper(trim($currency)),
                ];
            }
        }

        return $invoices;
    }

    public function supports(string $extension): bool
    {
        return strtolower($extension) === 'csv';
    }
}
