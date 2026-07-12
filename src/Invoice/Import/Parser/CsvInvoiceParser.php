<?php

declare(strict_types=1);

namespace App\Invoice\Import\Parser;

use App\Invoice\Model\InvoiceData;
use App\Invoice\Model\Money;

/**
 * Parses the tab-separated invoice format.
 * Column order: amount, currency, name, date.
 */
final class CsvInvoiceParser implements InvoiceFileParser
{
    private const DELIMITER = "\t";

    public function supports(string $filePath): bool
    {
        return str_ends_with(strtolower($filePath), '.csv');
    }

    public function parse(string $filePath): iterable
    {
        $lines = @file($filePath, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new \RuntimeException(sprintf('Unable to read file "%s".', $filePath));
        }

        foreach ($lines as $line) {
            // PHP 8.4: $escape must be passed explicitly; "" disables escaping.
            $cols = str_getcsv($line, self::DELIMITER, '"', '');

            yield new InvoiceData(
                name: (string) ($cols[2] ?? ''),
                amountCents: Money::toCents($cols[0] ?? 0),
                currency: (string) ($cols[1] ?? ''),
                date: isset($cols[3]) ? (string) $cols[3] : null,
            );
        }
    }
}
