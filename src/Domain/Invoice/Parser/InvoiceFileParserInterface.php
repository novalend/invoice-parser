<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

interface InvoiceFileParserInterface
{
    /**
     * @param string $content Raw file content
     * @return array<array{name: string, amount: string}>
     */
    public function parse(string $content): array;

    /**
     * Returns true if this parser supports the given file extension
     */
    public function supports(string $extension): bool;
}
