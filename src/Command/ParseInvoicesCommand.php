<?php

declare(strict_types=1);


namespace App\Command;

use App\Factory\InvoiceParserFactory;
use App\Service\InvoiceParser;
use App\Service\InvoicePersister;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:parse',
    description: 'Lecture et importation des lignes de factures'
)]
class ParseInvoicesCommand extends Command
{
    public function __construct(
        private readonly InvoiceParserFactory $invoiceParserFactory,
        private readonly InvoicePersister $invoicePersister
    ){
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $files = [
            ['path' => 'data/invoices.json', 'format' => 'json'],
            ['path' => 'data/invoices.csv',  'format' => 'csv'],
        ];

        foreach ($files as $file) {
            $output->writeln("🔍 Parsing file: {$file['path']} (format: {$file['format']})");

            $content = @file_get_contents($file['path']);
            // @TODO : Créer un continue dans le cas d'impossibilité de lire le fichier

            try {
                $parser = $this->invoiceParserFactory->create($file['format']);
                $invoiceInputs = $parser->parse($content);
                $invoices = $this->invoicePersister->persistInvoices($invoiceInputs);

                $output->writeln("✅ Importé : " . count($invoices) . " facture(s)");
            } catch (\Throwable $e) {
                $output->writeln("<error>❌ Erreur : {$e->getMessage()}</error>");
            }
        }

        return Command::SUCCESS;
    }
}
