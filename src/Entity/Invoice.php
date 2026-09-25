<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InvoiceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InvoiceRepository::class)]
class Invoice
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(type: 'string')]
    public string $name;

    #[ORM\Column(type: 'float')]
    public float $amount;

    #[ORM\Column(type: 'string')]
    public string $currency;

    public function __construct(string $name, float $amount, string $currency)
    {
        $this->name = $name;
        $this->amount = $amount;
        $this->currency = $currency;
    }
}
