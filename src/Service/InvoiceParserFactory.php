<?php

declare(strict_types=1);

namespace App\Service;

class InvoiceParserFactory
{
    private JsonInvoiceParser $jsonParser;
    private CsvInvoiceParser $csvParser;

    public function __construct(
        JsonInvoiceParser $jsonParser,
        CsvInvoiceParser $csvParser
    ) {
        $this->jsonParser = $jsonParser;
        $this->csvParser = $csvParser;
    }

    public function getParser(string $filePath): InvoiceParserInterface
    {
        if (str_ends_with($filePath, '.json')) {
            return $this->jsonParser;
        }

        if (str_ends_with($filePath, '.csv')) {
            return $this->csvParser;
        }

        throw new \RuntimeException("Format de fichier non pris en charge.");
    }
}