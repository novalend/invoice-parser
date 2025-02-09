<?php

declare(strict_types=1);


namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    //J’ai appliqué le Repository Pattern via InvoiceRepository
    
    public function save(Invoice $invoice): void
    {
        $entityManager = $this->getEntityManager(); 
        $entityManager->persist($invoice);
        $entityManager->flush();
    }
}
