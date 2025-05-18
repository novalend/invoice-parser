<?php

declare(strict_types=1);

namespace App\Service;

use App\Constant\FileConstant;
use App\Exception\UnsupportedFormatException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

class InvoiceImportService
{
    public function __construct(
        private readonly CsvInvoiceParser  $csvParser,
        private readonly JsonInvoiceParser $jsonParser,
        private readonly InvoiceProcessor  $processor,
    ) {}

    public function importData(OutputInterface $output): int
    {
        $output->writeln('Importing invoices...');
        $responseCode = Command::SUCCESS;
        $matchedFiles = 0;

        foreach (glob('data/*.{' . implode(',', FileConstant::SUPPORTED_FORMATS) . '}', GLOB_BRACE) as $filePath) {
            try {
                $matchedFiles++;
                $this->import($filePath);
            } catch (UnsupportedFormatException $e) {
                $output->writeln('<error>Unsupported file format: ' . $filePath . '</error>');
                $responseCode = Command::FAILURE;
            } catch (\Exception $e) {
                $output->writeln('<error>Error importing file: ' . $filePath . ':' . $e->getMessage() . '</error>');
                $responseCode = Command::FAILURE;
            } finally {
                // unlink($filePath);
            }
        }

        if ($matchedFiles === 0) {
            $output->writeln('<info>No files found to import.</info>');
            $responseCode = Command::FAILURE;
        }

        if ($responseCode === Command::SUCCESS) {
            $output->writeln('<info>All files imported successfully.</info>');
        } else {
            $output->writeln('<error>Some files failed to import.</error>');
        }

        return $responseCode;
    }

    public function import(string $filePath): void
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $parser = match ($ext) {
            FileConstant::CSV  => $this->csvParser,
            FileConstant::JSON => $this->jsonParser,
            default => throw UnsupportedFormatException::forExtension($ext),
        };

        $invoices = $parser->parse($filePath);
        $this->processor->process($invoices);
    }
}
