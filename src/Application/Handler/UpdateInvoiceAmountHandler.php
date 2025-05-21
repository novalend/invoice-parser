<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\UpdateInvoiceAmountCommand;
use App\Domain\Invoice\Entity\Invoice;
use App\Domain\Invoice\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoice\Exception\InvoiceNotFoundException;

class UpdateInvoiceAmountHandler
{
    public function __construct(
        private readonly InvoiceRepositoryInterface $repository
    ) {}

    public function __invoke(UpdateInvoiceAmountCommand $command): void
    {
        $invoice = $this->repository->findOneByCustomerName($command->customerName)
            ?? new Invoice($command->customerName, $command->amount, $command->currency);

        if ($invoice instanceof Invoice && $this->repository->findOneByCustomerName($command->customerName)) {
            $invoice->updateAmount($command->amount);
        }

        $this->repository->save($invoice);

    }
}
