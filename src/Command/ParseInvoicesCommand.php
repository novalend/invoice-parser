<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\InvoiceParser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputArgument;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{
    private InvoiceParser $parser;

    public function __construct(InvoiceParser $parser)
    {
        parent::__construct();
        $this->parser = $parser;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Parse un fichier de factures et met à jour la base de données')
            ->addArgument('filePath', InputArgument::REQUIRED, 'Chemin du fichier à parser');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filePath = $input->getArgument('filePath');

        if (!file_exists($filePath)) {
            $output->writeln("<error>Le fichier $filePath n'existe pas.</error>");
            return Command::FAILURE;
        }

        $parser = $this->parser->getParser($filePath);

        if (!$parser) {
            $output->writeln("<error>Aucun parser trouvé pour ce fichier.</error>");
            return Command::FAILURE;
        }

        try {
            $output->writeln("<info>Début du parsing...</info>");
            $parser->parse($filePath);
            $output->writeln("<info>Le fichier $filePath a été traité avec succès.</info>");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln("<error>Erreur lors du parsing : {$e->getMessage()}</error>");
            return Command::FAILURE;
        }
    }
}
