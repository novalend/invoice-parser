<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Repository;

use App\Domain\Invoice\Entity\Invoice;
use App\Domain\Invoice\ValueObject\CustomerName;

interface InvoiceRepositoryInterface
{
    public function findOneByCustomerName(CustomerName $name): ?Invoice;

    public function save(Invoice $invoice): void;
}
