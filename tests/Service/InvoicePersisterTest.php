<?php

namespace App\Tests\Service;

use App\DTO\InvoiceInput;
use App\Entity\Invoice;
use App\Service\InvoicePersister;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class InvoicePersisterTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private InvoicePersister $invoicePersister;

    protected function setUp(): void {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->invoicePersister = new InvoicePersister($this->entityManager);
    }

    public function testPersistInvoicesPersistsAllEntities(): void
    {
        $dto1 = new InvoiceInput();
        $dto1->name = 'Hitema';
        $dto1->amount = 100.0;
        $dto1->currency = 'EUR';

        $dto2 = new InvoiceInput();
        $dto2->name = 'Novalend';
        $dto2->amount = 50.5;
        $dto2->currency = 'USD';

        $inputs = [$dto1, $dto2];

        // Le service doit persist autant de fois que d'élément présent en entrée
        $this->entityManager
            ->expects($this->exactly(sizeof($inputs)))
            ->method('persist')
            ->with($this->isInstanceOf(Invoice::class));

        // Le service doit flush qu'une seule fois
        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->invoicePersister->persistInvoices($inputs);

        $this->assertCount(2, $result);
        $this->assertInstanceOf(Invoice::class, $result[0]);
        $this->assertEquals('Hitema', $result[0]->getName());
        $this->assertEquals(100.0, $result[0]->getAmount());
        $this->assertEquals('EUR', $result[0]->getCurrency());
    }

    // @TODO Vérifier que les données persister sont en BDD, passage en KernelTestCase ??
}
