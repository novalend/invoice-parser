<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "invoices")]
class Invoice
{
    // J'ai appliqué l'encapsulation pour protéger les données et respecter les bonnes pratiques de POO.
    // Les propriétés sont désormais privées et accessibles via des getters et setters.

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    // J'ai renommé l'attribut 'name' en 'invoiceNumber' pour correspondre à la clé 'invoice_number' dans le fichier JSON.
    // Cela rend le code plus cohérent et facilite le mapping des données.
    #[ORM\Column(type: "string")]
    private string $invoiceNumber;

    // J'ai ajouté un nouvel attribut 'date' pour stocker la date de la facture.
    // Cet attribut correspond à la clé 'date' dans le fichier JSON.
    #[ORM\Column(type: "datetime")]
    private \DateTime $date;

    // J'ai conservé l'attribut 'amount' pour stocker le montant de la facture.
    // Cet attribut correspond à la clé 'amount' dans le fichier JSON.
    #[ORM\Column(type: "float")]
    private float $amount;

    // J'ai supprimé l'attribut 'currency' car il n'est pas présent dans le fichier JSON.
    // Si nécessaire, cet attribut peut être réintroduit ultérieurement.


    public function getId(): ?int { return $this->id; }

    public function getInvoiceNumber(): string { return $this->invoiceNumber; }
    public function setInvoiceNumber(string $invoiceNumber): void { $this->invoiceNumber = $invoiceNumber; }

    public function getDate(): \DateTime { return $this->date; }
    public function setDate(\DateTime $date): void { $this->date = $date; }

    public function getAmount(): float { return $this->amount; }
    public function setAmount(float $amount): void { $this->amount = $amount; }
}
