<?php

declare(strict_types=1);

namespace App\Parser;

use App\Entity\Invoice;
use App\Parser\Exception\InvoiceParsingException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Strategy extracting invoices from a file. Supporting a new file format
 * only requires a new implementation: it is registered automatically.
 */
#[AutoconfigureTag(self::TAG)]
interface InvoiceFileParserInterface
{
    public const TAG = 'app.invoice_file_parser';

    public function supports(string $filePath): bool;

    /**
     * @return iterable<Invoice>
     *
     * @throws InvoiceParsingException
     */
    public function parse(string $filePath): iterable;
}
