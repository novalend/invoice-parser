<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\InvoiceUpdateDTO;
use App\Exception\FileNotReadableException;
use App\Exception\ParseException;
use App\Interface\InvoiceParserInterface;

class CsvInvoiceParser implements InvoiceParserInterface
{
    /**
     * Parses a CSV file and returns an array of InvoiceUpdateDTO objects.
     *
     * @param string $filePath The path to the CSV file.
     *
     * @return InvoiceUpdateDTO[] An array of InvoiceUpdateDTO objects.
     */
    public function parse(string $filePath): array
    {
        if (!is_readable($filePath)) {
            throw FileNotReadableException::forPath($filePath);
        }

        $invoices = [];

        if (false === ($handle = fopen($filePath, 'r'))) {
            throw ParseException::csvError($filePath);
        }

        while (($row = fgetcsv($handle, 0, "\t")) !== false) {
            if (count($row) < 3) {
                continue;
            }

            [$amount, $currency, $name] = $row;

            $invoices[] = new InvoiceUpdateDTO(
                name: $name,
                amount: (float) $amount,
                currency: $currency
            );
        }

        fclose($handle);

        return $invoices;
    }
}
