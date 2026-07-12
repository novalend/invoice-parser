<?php

declare(strict_types=1);

namespace App\Invoice\Command;

use App\Invoice\Import\InvoiceImporter;
use App\Invoice\Import\WriteMode;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:parse',
    description: 'Parse invoice files (JSON/CSV) and update matching invoice rows.',
)]
final class ParseInvoicesCommand extends Command
{
    /** @var string[] */
    private const array DEFAULT_FILES = ['data/invoices.json', 'data/invoices.csv'];

    public function __construct(
        private readonly InvoiceImporter $importer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'files',
                InputArgument::IS_ARRAY | InputArgument::OPTIONAL,
                'Invoice files to parse (relative to the project dir unless absolute).',
                self::DEFAULT_FILES,
            )
            ->addOption(
                'mode',
                'm',
                InputOption::VALUE_REQUIRED,
                \sprintf(
                    'How to push data: "%s" (default) or "%s" (update rows matched by name).',
                    WriteMode::Insert->value,
                    WriteMode::Update->value,
                ),
                WriteMode::Insert->value,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string[] $files */
        $files = $input->getArgument('files');

        $modeValue = (string) $input->getOption('mode');
        $mode = WriteMode::tryFrom($modeValue);
        if (null === $mode) {
            $io->error(\sprintf(
                'Invalid mode "%s". Expected "%s" or "%s".',
                $modeValue,
                WriteMode::Insert->value,
                WriteMode::Update->value,
            ));

            return Command::INVALID;
        }

        $verb = WriteMode::Update === $mode ? 'Updated' : 'Inserted';

        foreach ($files as $file) {
            try {
                $affected = $this->importer->import($this->resolvePath($file), $mode);
                $io->success(\sprintf('%s %d invoice(s) from "%s".', $verb, $affected, $file));
            } catch (\Throwable $e) {
                $io->error(\sprintf('Failed to import "%s": %s', $file, $e->getMessage()));

                return Command::FAILURE;
            }
        }

        return Command::SUCCESS;
    }

    private function resolvePath(string $file): string
    {
        return str_starts_with($file, '/') ? $file : $this->projectDir.'/'.$file;
    }
}
