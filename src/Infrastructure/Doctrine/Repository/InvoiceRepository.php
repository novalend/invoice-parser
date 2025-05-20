<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository;

use App\Domain\Invoice\Entity\Invoice;
use App\Domain\Invoice\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoice\ValueObject\CustomerName;
use Doctrine\ORM\EntityManagerInterface;

final class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    public function findOneByCustomerName(CustomerName $name): ?Invoice
    {
        return $this->em->getRepository(Invoice::class)
            ->findOneBy(['name' => $name->getValue()]);
    }

    public function save(Invoice $invoice): void
    {
        $this->em->persist($invoice);
        $this->em->flush();
    }
}
