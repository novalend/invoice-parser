<?php

declare(strict_types=1);

namespace App\Parser;

use App\Parser\Exception\InvalidInvoiceDataException;
use App\Parser\Exception\InvoiceParsingException;

/**
 * Parses a headerless delimited file whose columns are: amount, currency, name, date.
 */
final class CsvInvoiceFileParser implements InvoiceFileParserInterface
{
    private const COLUMN_AMOUNT = 0;
    private const COLUMN_CURRENCY = 1;
    private const COLUMN_NAME = 2;

    public function __construct(
        private readonly InvoiceFactory $invoiceFactory,
        private readonly string $delimiter = "\t",
    ) {
    }

    public function supports(string $filePath): bool
    {
        return 'csv' === strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    }

    public function parse(string $filePath): iterable
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw InvoiceParsingException::unreadableFile($filePath);
        }

        $file = new \SplFileObject($filePath);
        $file->setFlags(\SplFileObject::DROP_NEW_LINE);

        // Streams the file line by line to keep memory usage flat on large files.
        foreach ($file as $index => $line) {
            if (!is_string($line) || '' === trim($line)) {
                continue;
            }

            $context = sprintf('%s, line %d', $filePath, $index + 1);
            $row = str_getcsv($line, $this->delimiter);
            if (count($row) <= self::COLUMN_NAME) {
                throw InvalidInvoiceDataException::create($context, sprintf('expected at least %d columns, got %d', self::COLUMN_NAME + 1, count($row)));
            }

            yield $this->invoiceFactory->create(
                $row[self::COLUMN_AMOUNT],
                $row[self::COLUMN_CURRENCY],
                $row[self::COLUMN_NAME],
                $context,
            );
        }
    }
}
