<?php

declare(strict_types=1);

namespace App\Command;

use App\Parser\Exception\InvoiceParsingException;
use App\Parser\InvoiceFileParserResolver;
use App\Service\InvoiceUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:parse', description: 'Parses invoice files and updates the stored invoice amounts.')]
class ParseInvoicesCommand extends Command
{
    private const DEFAULT_FILES = ['data/invoices.json', 'data/invoices.csv'];

    public function __construct(
        private readonly InvoiceFileParserResolver $parserResolver,
        private readonly InvoiceUpdater $invoiceUpdater,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'files',
            InputArgument::IS_ARRAY | InputArgument::OPTIONAL,
            sprintf('Invoice files to parse (default: %s)', implode(', ', self::DEFAULT_FILES)),
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var string[] $files */
        $files = $input->getArgument('files');
        if ([] === $files) {
            $files = array_map(fn (string $file): string => $this->projectDir.'/'.$file, self::DEFAULT_FILES);
        }

        $status = Command::SUCCESS;
        foreach ($files as $file) {
            $io->section($file);

            try {
                // Parse the whole file before touching the database: an invalid record aborts the file cleanly.
                $invoices = [...$this->parserResolver->resolve($file)->parse($file)];
            } catch (InvoiceParsingException $e) {
                $io->error($e->getMessage());
                $status = Command::FAILURE;
                continue;
            }

            $report = $this->invoiceUpdater->update($invoices);

            $io->writeln(sprintf('%d invoice(s) parsed, %d updated.', count($invoices), $report->updated));
            if ([] !== $report->notFoundNames) {
                $io->warning(sprintf('No stored invoice found for: %s', implode(', ', $report->notFoundNames)));
            }
        }

        return $status;
    }
}
