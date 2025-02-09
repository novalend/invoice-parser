<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\InvoiceParserFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:parse',
    description: 'Parse les fichiers de factures (JSON ou CSV) et les enregistre en base de données.'
)]
class ParseInvoicesCommand extends Command
{
    private InvoiceParserFactory $parserFactory;

    public function __construct(InvoiceParserFactory $parserFactory)
    {
        parent::__construct();
        $this->parserFactory = $parserFactory;
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'file',
                InputArgument::REQUIRED | InputArgument::IS_ARRAY,
                'Le ou les fichiers de factures à parser (JSON ou CSV).'
            )
            ->setHelp('Cette commande permet de parser des fichiers de factures au format JSON ou CSV.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $files = $input->getArgument('file');

        foreach ($files as $file) {
            try {
                $parser = $this->parserFactory->getParser($file);

                if (str_ends_with($file, '.json')) {
                    $parser->parseJsonFile($file);
                } elseif (str_ends_with($file, '.csv')) {
                    $parser->parseCsvFile($file);
                }

                $io->success("Le fichier '$file' a été parsé avec succès.");
            } catch (\RuntimeException $e) {
                $io->error("Erreur lors du parsing du fichier '$file': " . $e->getMessage());
            }
        }

        return Command::SUCCESS;
    }
}