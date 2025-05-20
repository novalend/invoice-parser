<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Parser;

use RuntimeException;

class ParserFactory
{
    /**
     * @var InvoiceFileParserInterface[]
     */
    private array $parsers;

    public function __construct(iterable $parsers)
    {
        $this->parsers = $parsers instanceof \Traversable ? iterator_to_array($parsers) : $parsers;
    }

    public function getParserFor(string $extension): InvoiceFileParserInterface
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($extension)) {
                return $parser;
            }
        }

        throw new RuntimeException("No parser found for extension: " . $extension);
    }
}
