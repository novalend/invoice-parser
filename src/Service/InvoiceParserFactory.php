<?php
namespace App\Service;

class InvoiceParserFactory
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
