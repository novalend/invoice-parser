<?php

namespace App\Factory;

use App\Entity\Invoice;

class InvoiceFactory
{
    //j'ai ajouté Factory Pattern pour centraliser la création des factures.
    
    public static function create(string $invoiceNumber, string $date, float $amount): Invoice
    {
        $invoice = new Invoice();
        $invoice->setInvoiceNumber($invoiceNumber);
        $invoice->setDate(new \DateTime($date));
        $invoice->setAmount($amount);

        return $invoice;
    }
}
