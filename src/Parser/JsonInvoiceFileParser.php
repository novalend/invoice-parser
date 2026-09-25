<?php

declare(strict_types=1);

namespace App\Parser;

use App\Parser\Exception\InvalidInvoiceDataException;
use App\Parser\Exception\InvoiceParsingException;

/**
 * Parses a JSON array of objects: [{"montant": 12.5, "devise": "EUR", "nom": "John Doe", ...}].
 */
final class JsonInvoiceFileParser implements InvoiceFileParserInterface
{
    public function __construct(private readonly InvoiceFactory $invoiceFactory)
    {
    }

    public function supports(string $filePath): bool
    {
        return 'json' === strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    }

    public function parse(string $filePath): iterable
    {
        $content = is_file($filePath) && is_readable($filePath) ? file_get_contents($filePath) : false;
        if (false === $content) {
            throw InvoiceParsingException::unreadableFile($filePath);
        }

        try {
            $records = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvoiceParsingException(sprintf('File "%s" is not valid JSON: %s', $filePath, $e->getMessage()), 0, $e);
        }

        if (!is_array($records) || !array_is_list($records)) {
            throw new InvoiceParsingException(sprintf('File "%s" must contain a JSON array of invoices.', $filePath));
        }

        foreach ($records as $index => $record) {
            $context = sprintf('%s, record #%d', $filePath, $index + 1);
            if (!is_array($record)) {
                throw InvalidInvoiceDataException::create($context, 'record must be an object');
            }

            yield $this->invoiceFactory->create(
                $record['montant'] ?? null,
                $record['devise'] ?? null,
                $record['nom'] ?? null,
                $context,
            );
        }
    }
}
