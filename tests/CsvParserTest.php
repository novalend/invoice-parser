<?php

namespace App\Tests\Service;

use App\Repository\InvoiceRepository;
use App\Service\CsvParser;
use PHPUnit\Framework\TestCase;

class CsvParserTest extends TestCase
{
    public function testParseCallsUpdateBatchCorrectly(): void
    {
        $content = <<<CSV
                        670.43\tEUR\tFrank Green\t2025-02-03
                        852.38\tEUR\tJohn Doe\t2025-02-03
                        135.87\tUSD\tJane Smith\t2025-02-03
                        572.52\tJPY\tJane Smith\t2025-02-03
                        719.77\tGBP\tCharlie Davis\t2025-02-03
                        648.78\tJPY\tFrank Green\t2025-02-03
                        72.04\tJPY\tEve White\t2025-02-03
                        730.02\tGBP\tDavid Wilson\t2025-02-03
                        899.88\tEUR\tHannah Blue\t2025-02-03
                        450.61\tEUR\tAlice Johnson\t2025-02-03
                        CSV;

        $mockRepo = $this->createMock(InvoiceRepository::class);

        $mockRepo->expects($this->once())
            ->method('updateAmountsByNames')
            ->with($this->callback(function ($batch) {
                return count($batch) === 10 &&
                    $batch[0]['name'] === 'Frank Green' &&
                    $batch[0]['amount'] === '670.43';
            }));

        $csvParser = new CsvParser($mockRepo);

        $filePath = sys_get_temp_dir() . '/test_invoices.csv';

        file_put_contents($filePath, str_replace('\t', "\t", $content));

        $csvParser->parse($filePath);

        unlink($filePath);
    }
}
