<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Invoice;
use App\Repository\InvoiceRepository;
use App\Service\CsvInvoiceParser;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CsvInvoiceParserTest extends TestCase
{
    private InvoiceRepository $invoiceRepository;
    private LoggerInterface $logger;
    private CsvInvoiceParser $csvInvoiceParser;

    protected function setUp(): void
    {
        $this->invoiceRepository = $this->createMock(InvoiceRepository::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        CsvInvoiceParser::setLogger($this->logger);
        $this->csvInvoiceParser = new CsvInvoiceParser($this->invoiceRepository, $this->logger);
    }

    public function testParseCsvFile(): void
    {
        $csvFile = tempnam(sys_get_temp_dir(), 'test_') . '.csv';
        file_put_contents($csvFile, "INV001,2023-10-01,100.50\nINV002,2023-10-02,200.75");

        $this->invoiceRepository
            ->expects($this->exactly(2))
            ->method('save')
            ->with($this->isInstanceOf(Invoice::class));

        $this->csvInvoiceParser->parseCsvFile($csvFile);

        unlink($csvFile);
    }

    public function testParseCsvFileWithInvalidData(): void
    {
        $csvFile = tempnam(sys_get_temp_dir(), 'test_') . '.csv';
        file_put_contents($csvFile, "INV001,invalid-date,100.50");

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Erreur lors de l\'insertion de la facture CSV'));

        $this->csvInvoiceParser->parseCsvFile($csvFile);

        unlink($csvFile);
    }

    public function testDetectCsvSeparator(): void
    {
        $this->assertEquals(',', $this->csvInvoiceParser->detectCsvSeparator("a,b,c"));
        $this->assertEquals(';', $this->csvInvoiceParser->detectCsvSeparator("a;b;c"));
        $this->assertEquals("\t", $this->csvInvoiceParser->detectCsvSeparator("a\tb\tc"));
        $this->assertEquals(',', $this->csvInvoiceParser->detectCsvSeparator("a b c"));
    }
}
