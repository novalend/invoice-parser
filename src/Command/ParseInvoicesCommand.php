<?php

declare(strict_types=1);


namespace App\Command;

use App\Service\InvoiceParser;
use App\Service\ParserFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{
    private ParserFactory $parserFactory;

    public function __construct(ParserFactory $parserFactory)
    {
        parent::__construct();
        $this->parserFactory = $parserFactory;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Début du parse");

        $files = [
            'data/invoices.json',
            'data/invoices.csv',
        ];

        foreach ($files as $file) {
            $output->writeln("Parsing $file");
            $parser = $this->parserFactory->getParser($file);
            $parser->parse($file);
        }

        $output->writeln("Fin du parse");
        return Command::SUCCESS;
    }
}
