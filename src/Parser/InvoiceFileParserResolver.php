<?php

declare(strict_types=1);

namespace App\Parser;

use App\Parser\Exception\UnsupportedFileException;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

/**
 * Picks the parsing strategy able to handle a given file.
 */
class InvoiceFileParserResolver
{
    /**
     * @param iterable<InvoiceFileParserInterface> $parsers
     */
    public function __construct(
        #[TaggedIterator(InvoiceFileParserInterface::TAG)]
        private readonly iterable $parsers,
    ) {
    }

    /**
     * @throws UnsupportedFileException
     */
    public function resolve(string $filePath): InvoiceFileParserInterface
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($filePath)) {
                return $parser;
            }
        }

        throw UnsupportedFileException::forFile($filePath);
    }
}
