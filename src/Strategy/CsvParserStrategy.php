<?php

namespace App\Strategy;

use App\DTO\InvoiceInput;
use App\Exception\InvalidParsedContentException;

class CsvParserStrategy implements InvoiceParserStrategyInterface {
    private const FORMAT = 'csv';

    public function parse(mixed $content): array {
        if (!is_string($content)) {
            throw new InvalidParsedContentException('Content must be a string for '. self::FORMAT .' parsing.');
        }

        $lines = explode(PHP_EOL, trim($content));
        $invoices = [];

        foreach ($lines as $index => $line) {
            $fields = str_getcsv($line, "\t");

            if (count($fields) < 3) {
                throw new InvalidParsedContentException("Line $index does not contain the required number of fields.");
            }

            [$amount, $currency, $name] = $fields;

            if (empty($name) || !is_numeric($amount) || empty($currency)) {
                throw new InvalidParsedContentException("Line $index has invalid or missing invoice data.");
            }

            $dto = new InvoiceInput();
            $dto->name = $name;
            $dto->amount = (float) $amount;
            $dto->currency = $currency;

            $invoices[] = $dto;
        }

        return $invoices;
    }

    public function supports(string $format): bool
    {
        return strtolower($format) === self::FORMAT;
    }
}
