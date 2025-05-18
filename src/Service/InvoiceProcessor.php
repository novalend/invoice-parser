<?php

namespace App\Service;

use App\DTO\InvoiceUpdateDTO;
use App\Entity\Invoice;
use App\Repository\InvoiceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service to process invoices.
 */
class InvoiceProcessor
{
    public function __construct(private readonly InvoiceRepository $invoiceRepository, private readonly EntityManagerInterface $entityManager) {}

    /**
     * @param InvoiceUpdateDTO[] $invoices
     */
    public function process(array $invoices): void
    {
        foreach ($invoices as $invoice) {
            $invoiceEntity = $this->invoiceRepository->findOneBy(['name' => $invoice->name, 'currency' => $invoice->currency]) ?? new Invoice();
            $invoiceEntity->setName(name: $invoice->name);
            $invoiceEntity->setAmount(amount: $invoice->amount);
            $invoiceEntity->setCurrency(currency: $invoice->currency);

            if (!$invoiceEntity->getId()) {
                $this->entityManager->persist($invoiceEntity);
            }

            $this->entityManager->flush();
        }
    }
}
