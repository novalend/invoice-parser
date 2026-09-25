<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Invoice;
use App\Repository\InvoiceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Applies parsed invoices to the stored ones: the amount of every stored invoice
 * sharing the parsed invoice name is updated. Changes are flushed in a single
 * transaction, so a file is either fully applied or not at all.
 */
class InvoiceUpdater
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InvoiceRepository $invoiceRepository,
    ) {
    }

    /**
     * @param iterable<Invoice> $parsedInvoices
     */
    public function update(iterable $parsedInvoices): InvoiceUpdateReport
    {
        $parsedInvoices = is_array($parsedInvoices) ? $parsedInvoices : iterator_to_array($parsedInvoices, false);
        if ([] === $parsedInvoices) {
            return new InvoiceUpdateReport(0, []);
        }

        $storedInvoicesByName = $this->findStoredInvoicesByName($parsedInvoices);

        $updated = 0;
        $notFoundNames = [];
        foreach ($parsedInvoices as $parsedInvoice) {
            $storedInvoices = $storedInvoicesByName[$parsedInvoice->name] ?? [];
            if ([] === $storedInvoices) {
                $notFoundNames[] = $parsedInvoice->name;
                continue;
            }

            foreach ($storedInvoices as $storedInvoice) {
                $storedInvoice->amount = $parsedInvoice->amount;
            }
            ++$updated;
        }

        // Doctrine issues one "UPDATE invoice ... WHERE id = ?" per modified entity.
        $this->entityManager->wrapInTransaction(static function (EntityManagerInterface $entityManager): void {
            $entityManager->flush();
        });

        return new InvoiceUpdateReport($updated, array_values(array_unique($notFoundNames)));
    }

    /**
     * Loads all the needed invoices in one query instead of one query per parsed invoice.
     *
     * @param Invoice[] $parsedInvoices
     *
     * @return array<string, Invoice[]>
     */
    private function findStoredInvoicesByName(array $parsedInvoices): array
    {
        $names = array_values(array_unique(array_map(static fn (Invoice $invoice): string => $invoice->name, $parsedInvoices)));

        $storedInvoicesByName = [];
        foreach ($this->invoiceRepository->findBy(['name' => $names]) as $storedInvoice) {
            $storedInvoicesByName[$storedInvoice->name][] = $storedInvoice;
        }

        return $storedInvoicesByName;
    }
}
