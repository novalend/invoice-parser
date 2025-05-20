<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Invoice\ValueObject\Amount;
use App\Domain\Invoice\ValueObject\Currency;
use App\Domain\Invoice\ValueObject\CustomerName;

final class UpdateInvoiceAmountCommand
{
    public readonly CustomerName $customerName;
    public readonly Amount $amount;
    public readonly Currency $currency;

    public function __construct(string $name, float|string $amount,string $currency)
    {
        $this->customerName = new CustomerName($name);
        $this->amount = new Amount($amount);
        $this->currency = new Currency($currency);
    }
}
