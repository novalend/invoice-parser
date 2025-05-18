<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\InvoiceUpdateDTO;
use App\Entity\Invoice;
use App\Repository\InvoiceRepository;
use App\Service\InvoiceProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class InvoiceProcessorTest extends TestCase
{
    public function testUpdatesAreApplied(): void
    {
        $invoice = new Invoice();
        $invoice->id = 30;
        $invoice->name = 'Jane Smith';
        $invoice->amount = 0.0;
        $invoice->currency = 'USD';

        $invoiceRepository = $this->createMock(InvoiceRepository::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $invoiceRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'Jane Smith', 'currency' => 'USD'])
            ->willReturn($invoice);

        $entityManager->expects($this->once())
            ->method('flush');

        /**
         * @var InvoiceRepository $invoiceRepository
         * @var EntityManagerInterface $entityManager
         */
        $processor = new InvoiceProcessor($invoiceRepository, $entityManager);

        $dto = new InvoiceUpdateDTO('Jane Smith', 135.87, 'USD');
        $processor->process([$dto]);

        $this->assertEquals(135.87, $invoice->amount);
        $this->assertEquals('USD', $invoice->currency);
    }
}
