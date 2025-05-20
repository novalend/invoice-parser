<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Invoice\Parser\ParserFactory;
use Doctrine\ORM\EntityManagerInterface;

class InvoiceParser
{
    private EntityManagerInterface $em;
    private ParserFactory $parserFactory;

    public function __construct(
        EntityManagerInterface $em,
        ParserFactory $parserFactory
    ) {
        $this->em = $em;
        $this->parserFactory = $parserFactory;
    }

    public function parse(string $fp): void
    {
        $content = file_get_contents($fp);
        $extension = pathinfo($fp, PATHINFO_EXTENSION);
        $parser = $this->parserFactory->getParserFor($extension);

        $invoices = $parser->parse($content);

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
