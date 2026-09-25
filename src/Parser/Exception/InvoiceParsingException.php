<?php

declare(strict_types=1);

namespace App\Parser\Exception;

/**
 * Base exception for any error raised while extracting invoices from a file.
 */
class InvoiceParsingException extends \RuntimeException
{
    public static function unreadableFile(string $filePath): self
    {
        return new self(sprintf('File "%s" does not exist or is not readable.', $filePath));
    }
}
