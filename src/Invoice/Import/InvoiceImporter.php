<?php

declare(strict_types=1);

namespace App\Invoice\Import;

use App\Invoice\Import\Parser\InvoiceFileParser;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Orchestrates an invoice import: reads a file with the format parser that
 * supports it, then hands the parsed rows to the writer for persistence.
 */
final class InvoiceImporter
{
    /**
     * @param iterable<InvoiceFileParser> $fileParsers
     */
    public function __construct(
        #[AutowireIterator('app.invoice_file_parser')]
        private readonly iterable $fileParsers,
        private readonly InvoiceWriter $writer,
    ) {
    }

    /**
     * @return int number of rows affected (inserted or updated)
     */
    public function import(string $filePath, WriteMode $mode = WriteMode::Insert): int
    {
        foreach ($this->fileParsers as $fileParser) {
            if ($fileParser->supports($filePath)) {
                return $this->writer->write($fileParser->parse($filePath), $mode);
            }
        }

        throw new \InvalidArgumentException(
            sprintf('No parser supports file "%s".', $filePath),
        );
    }
}
