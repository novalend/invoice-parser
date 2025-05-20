<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Parser\InvoiceJsonParser;
use App\Service\Parser\InvoiceCsvParser;
use Doctrine\ORM\EntityManagerInterface;

class InvoiceParser
{
    private EntityManagerInterface $em;
    private InvoiceJsonParser $jsonParser;
    private InvoiceCsvParser $csvParser;

    public function __construct(
        EntityManagerInterface $em,
        InvoiceJsonParser $jsonParser,
        InvoiceCsvParser $csvParser
    ) {
        $this->em = $em;
        $this->jsonParser = $jsonParser;
        $this->csvParser = $csvParser;
    }

    public function parse(string $fp): void
    {
        $content = file_get_contents($fp);
        $invoices = [];

        if (str_contains($fp, 'json')) {
            $invoices = $this->jsonParser->parse($content);
        } elseif (str_contains($fp, 'csv')) {
            $invoices = $this->csvParser->parse($content);
        }

        foreach ($invoices as $invoice) {
            $amount = $invoice['amount'];
            $name = $invoice['name'];

            $this->em->getConnection()->executeStatement(
                "UPDATE invoice SET amount = :amount WHERE name = :name",
                ['amount' => $amount, 'name' => $name]
            );
        }
    }
}
