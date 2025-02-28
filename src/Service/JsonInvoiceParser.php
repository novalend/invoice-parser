<?php

namespace App\Service;

use App\Repository\InvoiceRepository;

class JsonInvoiceParser extends AbstractInvoiceParser
{

    public function __construct(InvoiceRepository $invoiceRepository)
    {
        parent::__construct($invoiceRepository, 'json');
    }

    public function parse(string $filePath): void
    {
        $fileContent = file_get_contents($filePath);
        $invoices = json_decode($fileContent, true);

        if (!is_array($invoices)) {
            throw new \Exception("Le fichier JSON n'est pas valide : $filePath");
        }

        foreach ($invoices as $invoice) {
            if (isset($invoice['nom'], $invoice['montant'])) {
                $this->updateInvoice($invoice['nom'], $invoice['montant']);
            }
        }
    }

}
