<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\InvoiceRepository;
use App\Service\InvoiceParser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{
    public const BATSHSIZE = 100;

    private InvoiceParser $parser;

    private InvoiceRepository $invoiceRepository;

    public function __construct(InvoiceParser $parser, InvoiceRepository $invoiceRepository)
    {
        parent::__construct();
        $this->parser = $parser;
        $this->invoiceRepository = $invoiceRepository;
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->setDescription('Parse each file and update the amount of each invoice in database')
            ->addArgument('files', InputArgument::IS_ARRAY | InputArgument::REQUIRED, 'Files to parse')
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Executing command "app:parse"');

        $errorCount = 0;

        foreach ($input->getArgument('files') as $file) {
            try {
                $io->text('Parse file: '.$file);

                $invoices = $this->parser->parse($file);
                $count = $this->invoiceRepository->updateInvoices($invoices, self::BATSHSIZE);

                $io->text($count.' invoices updated');
            } catch (\Exception $e) {
                $io->error('Error Parsing file : "'.$file.'". '.$e->getMessage());
                ++$errorCount;
            }
        }

        if ($errorCount > 0) {
            $io->warning('All files parsed with "'.$errorCount.'" errors.');

            return Command::FAILURE;
        }

        $io->success('All files parsed successfully.');

        return Command::SUCCESS;
    }
}
