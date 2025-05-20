<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

class JsonParser implements InvoiceFileParserInterface
{
    public function parse(string $content): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $content);
        $invoices = [];
        $amount = '';
        $name = '';

        foreach ($lines as $line) {
            if (str_contains($line, 'montant')) {
                $amount = trim(str_replace('montant: ', '', $line), ',');
            }
            if (str_contains($line, 'nom')) {
                $name = trim(str_replace('nom: ', '', $line), ',');
            }
            if (str_contains($line, '}')) {
                $invoices[] = ['amount' => $amount, 'name' => $name];
            }
        }

        return $invoices;
    }

    public function supports(string $extension): bool
    {
        return strtolower($extension) === 'json';
    }
}
