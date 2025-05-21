<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

class JsonParser implements InvoiceFileParserInterface
{
    public function parse(string $content): array
    {
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        $invoices = [];
        foreach ($data as $row) {
            if (isset($row['montant'], $row['devise'], $row['nom'])) {
                $invoices[] = [
                    'montant' => $row['montant'],
                    'currency' => strtoupper($row['devise']),
                    'name' => $row['nom'],
                ];
            }
        }

        return $invoices;
    }

    public function supports(string $extension): bool
    {
        return strtolower($extension) === 'json';
    }
}
