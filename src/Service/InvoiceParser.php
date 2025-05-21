<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Invoice\Parser\ParserFactory;
use App\Application\Command\UpdateInvoiceAmountCommand;
use App\Application\Handler\UpdateInvoiceAmountHandler;

class InvoiceParser
{
    private ParserFactory $parserFactory;
    private UpdateInvoiceAmountHandler $handler;

    public function __construct(
        ParserFactory $parserFactory,
        UpdateInvoiceAmountHandler $handler
    ) {
        $this->parserFactory = $parserFactory;
        $this->handler = $handler;
    }

    public function parse(string $fp): void
    {
        $content = file_get_contents($fp);
        $extension = pathinfo($fp, PATHINFO_EXTENSION);
        $parser = $this->parserFactory->getParserFor($extension);

        $invoices = $parser->parse($content);

        foreach ($invoices as $invoice) {
            $command = new UpdateInvoiceAmountCommand(
                $invoice['name'],
                $invoice['montant'],
                $invoice['currency'],
            );

            ($this->handler)($command);
        }
    }
}
