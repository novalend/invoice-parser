<?php

namespace App\Strategy;

use App\DTO\InvoiceInput;
use App\Exception\InvalidParsedContentException;

class JsonParserStrategy implements InvoiceParserStrategyInterface {
    private const FORMAT = 'json';
    private const REQUIRED_KEYS = ['nom', 'montant', 'devise'];

    public function parse(mixed $content): array {
        try {
            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidParsedContentException('Invalid '.self::FORMAT.' format.', previous: $e); // @TODO : previous servira dans du monitoring maybe
        }

        if (!is_array($data)) {
            throw new InvalidParsedContentException('Parsed content is not an array.');
        }

        $invoices = [];

        foreach ($data as $invoice) {
            foreach (self::REQUIRED_KEYS as $key) {
                if (!isset($invoice[$key])) {
                    throw new InvalidParsedContentException("Missing required key: $key");
                }
            }

            $dto = new InvoiceInput();
            $dto->name = $invoice['nom'];
            $dto->amount = $invoice['montant'];
            $dto->currency = $invoice['devise'];

            $invoices[] = $dto;
        }

        return $invoices;
    }

    public function supports(string $format): bool
    {
        return strtolower($format) === self::FORMAT;
    }
}