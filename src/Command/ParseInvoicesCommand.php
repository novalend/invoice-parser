<?php

declare(strict_types=1);


namespace App\Command;

use App\Entity\Invoice;
use App\Service\InvoiceParser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{
    public function __construct(
        private readonly InvoiceParser $parser,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $files = ['data/invoices.json', 'data/invoices.csv'];
        $countBefore = $this->em->getRepository(Invoice::class)->count([]);
        $io->note(sprintf('Factures en base avant parsing : %d', $countBefore));

        foreach ($files as $file) {
            $processed = $this->parser->parse($file);
            $io->writeln(sprintf('  %s → %d ligne(s) traitée(s)', $file, $processed));
        }

        $countAfter = $this->em->getRepository(Invoice::class)->count([]);
        $io->success(sprintf('Factures en base après parsing : %d (delta : %+d)', $countAfter, $countAfter - $countBefore));

        return Command::SUCCESS;
    }
}
