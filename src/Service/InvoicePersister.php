<?php

namespace App\Service;

use App\DTO\InvoiceInput;
use App\Entity\Invoice;
use Doctrine\ORM\EntityManagerInterface;

class InvoicePersister
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {}

    public function persistInvoices(array $invoiceInputs): array
    {
        $persistedInvoices = [];

        foreach ($invoiceInputs as $dto) {
            $invoice = new Invoice();
            $invoice
                ->setName($dto->name)
                ->setAmount($dto->amount)
                ->setCurrency($dto->currency);

            $this->entityManager->persist($invoice);
            $persistedInvoices[] = $invoice;
        }

        $this->entityManager->flush();

        return $persistedInvoices;
    }
}
