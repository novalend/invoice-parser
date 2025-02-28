<?php

declare(strict_types=1);

namespace App\Service;

class InvoiceParser
{
    private array $parsers;

    public function __construct($parsers)
    {
        $this->parsers = $parsers;
    }

    public function getParser(string $filePath): ?AbstractInvoiceParser
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($filePath)) {
                return $parser;
            }
        }

        return null;
    }
}
