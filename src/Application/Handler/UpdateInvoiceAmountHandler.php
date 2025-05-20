<?php

declare(strict_types=1);

namespace App\Application\Handler;

use App\Application\Command\UpdateInvoiceAmountCommand;
use App\Domain\Invoice\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoice\Exception\InvoiceNotFoundException;

final class UpdateInvoiceAmountHandler
{
    public function __construct(
        private readonly InvoiceRepositoryInterface $repository
    ) {}

    public function __invoke(UpdateInvoiceAmountCommand $command): void
    {
        $invoice = $this->repository->findOneByCustomerName($command->customerName);

        if (!$invoice) {
            throw new InvoiceNotFoundException((string) $command->customerName);
        }

        $invoice->updateAmount($command->amount);
        $this->repository->save($invoice);
    }
}
