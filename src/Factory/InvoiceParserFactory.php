<?php

namespace App\Factory;

use App\Strategy\InvoiceParserStrategyInterface;

class InvoiceParserFactory {
    public function __construct(private readonly iterable $strategies) {}

    public function create(string $format): InvoiceParserStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($format)) {
                return $strategy;
            }
        }

        throw new \InvalidArgumentException("No parser found for the format : $format");
    }
}