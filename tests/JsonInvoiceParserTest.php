<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Invoice;
use App\Factory\InvoiceFactory;
use App\Repository\InvoiceRepository;
use App\Service\JsonInvoiceParser;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class JsonInvoiceParserTest extends TestCase
{
    private InvoiceRepository $invoiceRepository;
    private LoggerInterface $logger;
    private JsonInvoiceParser $jsonInvoiceParser;

    protected function setUp(): void
    {
        $this->invoiceRepository = $this->createMock(InvoiceRepository::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        JsonInvoiceParser::setLogger($this->logger);
        $this->jsonInvoiceParser = new JsonInvoiceParser($this->invoiceRepository, $this->logger);
    }

    public function testParseJsonFile(): void
    {
        $jsonFile = tempnam(sys_get_temp_dir(), 'test_') . '.json';
        file_put_contents($jsonFile, json_encode([
            ['invoice_number' => 'INV001', 'date' => '2023-10-01', 'amount' => 100.50],
            ['invoice_number' => 'INV002', 'date' => '2023-10-02', 'amount' => 200.75],
        ]));

        $this->invoiceRepository
            ->expects($this->exactly(2))
            ->method('save')
            ->with($this->isInstanceOf(Invoice::class));

        $this->jsonInvoiceParser->parseJsonFile($jsonFile);

        unlink($jsonFile);
    }

    public function testParseJsonFileWithInvalidData(): void
    {
        $jsonFile = tempnam(sys_get_temp_dir(), 'test_') . '.json';
        file_put_contents($jsonFile, 'invalid json');

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Erreur de parsing JSON'));

        $this->expectException(\RuntimeException::class);
        $this->jsonInvoiceParser->parseJsonFile($jsonFile);

        unlink($jsonFile);
    }
}
