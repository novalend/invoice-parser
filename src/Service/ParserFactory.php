<?php

namespace App\Service;

use InvalidArgumentException;

class ParserFactory
{
    private JsonParser $jsonParser;
    private CsvParser $csvParser;

    public function __construct(JsonParser $jsonParser, CsvParser $csvParser)
    {
        $this->jsonParser = $jsonParser;
        $this->csvParser = $csvParser;
    }

    public function getParser(string $filePath): ParserInterface
    {
        if (str_ends_with($filePath, '.json')) {
            return $this->jsonParser;
        } elseif (str_ends_with($filePath, '.csv')) {
            return $this->csvParser;
        }

        throw new InvalidArgumentException("Unsupported file type: $filePath");
    }
}

