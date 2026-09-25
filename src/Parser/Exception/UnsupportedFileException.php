<?php

declare(strict_types=1);

namespace App\Parser\Exception;

final class UnsupportedFileException extends InvoiceParsingException
{
    public static function forFile(string $filePath): self
    {
        return new self(sprintf('No parser supports the file "%s".', $filePath));
    }
}
