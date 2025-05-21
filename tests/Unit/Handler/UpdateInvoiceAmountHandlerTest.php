<?php

declare(strict_types=1);

namespace App\Tests\Unit\Handler;

use App\Application\Command\UpdateInvoiceAmountCommand;
use App\Application\Handler\UpdateInvoiceAmountHandler;
use App\Domain\Invoice\Entity\Invoice;
use App\Domain\Invoice\Exception\InvoiceNotFoundException;
use App\Domain\Invoice\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoice\ValueObject\Amount;
use App\Domain\Invoice\ValueObject\Currency;
use App\Domain\Invoice\ValueObject\CustomerName;
use PHPUnit\Framework\TestCase;

class UpdateInvoiceAmountHandlerTest extends TestCase
{
    public function testItUpdatesExistingInvoiceAmount(): void
    {
        $customerName = new CustomerName('Jane Doe');
        $initialAmount = new Amount(100);
        $currency = new Currency('EUR');
        $invoice = new Invoice($customerName, $initialAmount, $currency);

        $repository = $this->createMock(InvoiceRepositoryInterface::class);
        $repository->method('findOneByCustomerName')->willReturn($invoice);
        $repository->expects($this->once())->method('save')->with($invoice);

        $handler = new UpdateInvoiceAmountHandler($repository);

        $command = new UpdateInvoiceAmountCommand('Jane Doe', 250, 'EUR');
        $handler($command);

        $this->assertSame(250.0, $invoice->getAmount()->getValue());
    }

}
