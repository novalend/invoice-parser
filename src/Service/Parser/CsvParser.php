<?php

namespace App\Service\Parser;

use RuntimeException;

class CsvParser implements InvoiceParserInterface
{
    public function parse(string $filePath): iterable
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new RuntimeException("Failed to open CSV file: $filePath");
        }

        while (($fields = fgetcsv($handle, 0, "\t")) !== false) {
            if (count($fields) < 4) {
                throw new RuntimeException("Malformed CSV line");
            }

            yield [
                'amount' => (float)$fields[0],
                'currency' => $fields[1],
                'name' => $fields[2],
                'date' => $fields[3],
            ];
        }

        fclose($handle);
    }
}
