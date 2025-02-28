<?php
namespace App\Service;

use App\Repository\InvoiceRepository;

class CsvInvoiceParser extends AbstractInvoiceParser
{

    public function __construct(InvoiceRepository $invoiceRepository)
    {
        parent::__construct($invoiceRepository, 'json');
    }

    public function parse(string $filePath): void
    {
        $file = fopen($filePath, 'r');
        if (!$file) {
            throw new \Exception("Impossible d'ouvrir le fichier : $filePath");
        }

        while (($data = fgetcsv($file, 1000, "\t")) !== false) {
            $amount = $data[0] ?? null;
            $name = $data[2] ?? null;

            if ($amount && $name) {
                $this->updateInvoice($name, $amount);
            }
        }

        fclose($file);
    }

}
