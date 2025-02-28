<?php

declare(strict_types=1);


namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use \App\Entity\Invoice;

class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function update(string $name, string $amount)
    {
        $invoice = $this->_em->getRepository(Invoice::class)->findOneBy(['name' => $name]);

        if ($invoice) {
            $invoice->setAmount($amount);
            $this->_em->flush();
        }
    }

}
