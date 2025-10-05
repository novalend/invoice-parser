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
      /**
     * Met à jour le montant d'une facture par son nom
     * 
     * @param string $name Nom de la facture
     * @param float $amount Nouveau montant
     * @return int Nombre de lignes affectées
     */
    public function updateAmountByName(string $name, float $amount): int
    {
        // Utilise getEntityManager() au lieu de $this->_em
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->update(Invoice::class, 'i')
            ->set('i.amount', ':amount')
            ->where('i.name = :name')
            ->setParameter('amount', $amount)
            ->setParameter('name', $name)
            ->getQuery()
            ->execute();
    }
}
