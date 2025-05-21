<?php

declare(strict_types=1);

namespace App\Domain\Invoice\Entity;

use App\Domain\Invoice\ValueObject\Amount;
use App\Domain\Invoice\ValueObject\Currency;
use App\Domain\Invoice\ValueObject\CustomerName;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Invoice
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    public int $id;

    #[ORM\Column(type: 'string')]
    public string $name;

    #[ORM\Column(type: 'float')]
    public float $amount;

    #[ORM\Column(type: 'string')]
    public string $currency;

    public function __construct(CustomerName $name, Amount $amount, Currency $currency)
    {
        $this->name = (string) $name;
        $this->amount = $amount->getValue();
        $this->currency = $currency->getValue();
    }

    public function getCustomerName(): CustomerName
    {
        return new CustomerName($this->name);
    }

    public function updateAmount(Amount $amount): void
    {
        $this->amount = $amount->getValue();
    }

    public function getAmount(): Amount
    {
        return new Amount($this->amount);
    }
}
