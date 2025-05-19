<?php


namespace App\Service;

use App\Repository\InvoiceRepository;

class CsvParser implements ParserInterface
{
    private InvoiceRepository $invoiceRepository;
    public function __construct(InvoiceRepository $invoiceRepository)
    {
        $this->invoiceRepository = $invoiceRepository;
    }

    public function parse(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("CSV file not found: $filePath");
        }

        $updateLimit = 1000;
        $batch = [];

        $file = new \SplFileObject($filePath);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl("\t");

        foreach ($file as $row) {
            if (!isset($row[0], $row[2])) {
                continue;
            }

            $batch[] = ['amount' => $row[0], 'name' => $row[2]];

            if (count($batch) >= $updateLimit) {
                $this->updateBatch($batch);
                $batch = [];
            }
        }

        if (count($batch) > 0) {
            $this->updateBatch($batch);
        }
    }

    private function updateBatch(array $batch): void
    {
        $this->invoiceRepository->updateAmountsByNames($batch);
    }
}
