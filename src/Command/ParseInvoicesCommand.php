<?php

declare(strict_types=1);


namespace App\Command;

use App\Exception\ImportException;
use App\Import\ImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:parse')]
class ParseInvoicesCommand extends Command
{

    public function __construct(
        private readonly ImportService $importer
    ) {
        parent::__construct();
    }

    /**
     * @throws ImportException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $data = [
            'provider1' => 'data/invoices.json',
            'provider2' => 'data/invoices.csv'
        ];

        $errorFound = false;
        foreach ($data as $provider => $filepath) {
            $output->writeln("{$provider} : Importing file '{$filepath}'");

            try {
                $this->importer->import($provider, $filepath);
            } catch (ImportException $exception) {
                $errorFound = true;
                $output->writeln("Error while importing file ".$exception->getMessage());
                continue;
            }

            $output->writeln("{$provider} : Imported from '{$filepath}'");
        }

        return $errorFound ? Command::FAILURE : Command::SUCCESS;
    }
}
