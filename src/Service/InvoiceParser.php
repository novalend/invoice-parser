<?php

declare(strict_types=1);


namespace App\Service;

use App\Entity\Invoice;
use Doctrine\ORM\EntityManagerInterface;


class InvoiceParser
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function parse(string $path): int
    {
        $processed = 0;

        if (str_contains($path, 'json')) {
            $rows = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            foreach ($rows as $row) {
                $invoice = new Invoice();
                $invoice->name = $row['nom'];
                $invoice->amount = (float) $row['montant'];
                $invoice->currency = $row['devise'];
                $this->em->persist($invoice);
                $processed++;
            }
        } elseif (str_contains($path, 'csv')) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $columns = str_getcsv($line, "\t");
                $invoice = new Invoice();
                $invoice->amount = (float) $columns[0];
                $invoice->currency = $columns[1];
                $invoice->name = $columns[2];
                $this->em->persist($invoice);
                $processed++;
            }
        }

        $this->em->flush();

        return $processed;
    }
}
