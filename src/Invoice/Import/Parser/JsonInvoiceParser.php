<?php

declare(strict_types=1);

namespace App\Invoice\Import\Parser;

use App\Invoice\Model\InvoiceData;
use App\Invoice\Model\Money;

/**
 * Parses the JSON invoice format (French keys: montant, devise, nom, date)
 * using json_decode.
 */
final class JsonInvoiceParser implements InvoiceFileParser
{
    public function supports(string $filePath): bool
    {
        return str_ends_with(strtolower($filePath), '.json');
    }

    public function parse(string $filePath): iterable
    {
        $raw = @file_get_contents($filePath);
        
        if ($raw === false) {
            throw new \RuntimeException(sprintf('Unable to read file "%s".', $filePath));
        }

        try {
            /** @var array<int, array<string, mixed>> $rows */
            $rows = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException(
                sprintf('Invalid JSON in "%s": %s', $filePath, $e->getMessage()),
                0,
                $e,
            );
        }        

        foreach ($rows as $row) {
            yield new InvoiceData(
                name: (string) ($row['nom'] ?? ''),
                amountCents: Money::toCents($row['montant'] ?? 0),
                currency: (string) ($row['devise'] ?? ''),
                date: isset($row['date']) ? (string) $row['date'] : null,
            );
        }
    }
}
