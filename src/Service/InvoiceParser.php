<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\UnsupportedInvoiceFormatException;
use App\Service\Reader\InvoiceReaderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class InvoiceParser
{
    /**
     * @param iterable<InvoiceReaderInterface> $readers
     */
    public function __construct(
        #[AutowireIterator('app.invoice_reader')]
        private readonly iterable $readers,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function parse(string $path): int
    {
        $reader = $this->findReader($path);

        $processed = 0;
        foreach ($reader->read($path) as $invoice) {
            $this->em->persist($invoice);
            $processed++;
        }
        $this->em->flush();

        return $processed;
    }

    private function findReader(string $path): InvoiceReaderInterface
    {
        foreach ($this->readers as $reader) {
            if ($reader->supports($path)) {
                return $reader;
            }
        }

        throw new UnsupportedInvoiceFormatException($path);
    }
}
