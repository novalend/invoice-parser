<?php

namespace App\Strategy;

interface InvoiceParserStrategyInterface {
    public function parse(mixed $content): array;
    public function supports(string $format): bool;
}