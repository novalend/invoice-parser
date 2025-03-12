<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invoice>
 */
class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    // En partant du principe que c'est une refacto et que le code initial a le comportement voulu

    /**
     * Update invoices.
     *
     * @param array<Invoice> $invoicesData
     */
    public function updateInvoices(array $invoicesData, int $batchSize): int
    {
        $em = $this->getEntityManager();
        $i = 0;

        foreach ($invoicesData as $invoiceData) {
            if (null !== ($invoice = $this->findOneBy(['name' => $invoiceData->getName()]))) {
                $invoice->setAmount($invoiceData->getAmount());
                ++$i;
            }

            if (0 === $i % $batchSize) {
                $em->flush();
                $em->clear();
            }
        }

        if (0 !== $i % $batchSize) {
            $em->flush();
        }

        return $i;
    }

    // Si après vérification avec l'equipe il faut modifier toutes les valeurs et ajouter les nouvelles factures
    //
    // /**
    //  * Update invoices.
    //  *
    //  * @param array<Invoice> $invoicesData
    //  */
    // public function updateAndInsertInvoices(array $invoicesData, int $batchSize): int
    // {
    //     $em = $this->getEntityManager();
    //     $i = 0;
    //     $invoicesBatch = [];

    //     foreach ($invoicesData as $invoiceData) {
    //         if (isset($invoicesBatch[$invoiceData->getName()])) {
    //             $invoicesBatch[$invoiceData->getName()]
    //                 ->setAmount($invoiceData->getAmount())
    //                 ->setCurrency($invoiceData->getCurrency())
    //                 ->setDate($invoiceData->getDate())
    //             ;

    //             continue;
    //         } elseif (null !== ($invoice = $this->findOneBy(['name' => $invoiceData->getName()]))) {
    //             $invoice
    //                 ->setAmount($invoiceData->getAmount())
    //                 ->setCurrency($invoiceData->getCurrency())
    //                 ->setDate($invoiceData->getDate())
    //             ;
    //         } else {
    //             $em->persist($invoice = $invoiceData);
    //         }

    //         ++$i;

    //         $invoicesBatch[$invoice->getName()] = $invoice;

    //         if (0 === $i % $batchSize) {
    //             $em->flush();
    //             $em->clear();
    //             $invoicesBatch = [];
    //         }
    //     }

    //     if (0 !== $i % $batchSize) {
    //         $em->flush();
    //     }

    //     return $i;
    // }
}
