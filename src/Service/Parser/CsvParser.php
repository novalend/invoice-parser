<?php

declare(strict_types=1);

namespace App\Service\Parser;

class CsvParser implements ParserInterface
{
    public function supports(string $fp): bool
    {
        return str_ends_with($fp, '.csv');
    }

    public function parse(string $fp): array
    {
        if (!file_exists($fp)) {
            throw new \RuntimeException("Fichier CSV non trouvé : $fp");
        }

        $lines = file($fp, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $invoices = [];

        foreach ($lines as $line) {
            $row = str_getcsv($line, "\t"); 
            if (count($row) >= 3) {
                $invoices[] = [
                    'amount' => (float) ($row[0] ?? 0),
                    'name' => $row[2] ?? '',
                ];
            }
        }

        return $invoices;
    }
}
