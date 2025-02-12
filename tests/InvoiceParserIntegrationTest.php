<?php

declare(strict_types=1);

namespace App\Tests;

use App\Service\InvoiceParser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class InvoiceParserIntegrationTest extends TestCase
{
    /**
     * Supprime récursivement un dossier.
     */
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
        }
        rmdir($dir);
    }

    public function testParseFilesFromFolder(): void
    {
        // Création d'un dossier temporaire qui simulera le kernel.project_dir
        $tempDir = sys_get_temp_dir() . '/invoice_parser_test_' . uniqid();
        mkdir($tempDir . '/data/invoices', 0777, true);

        $csvContent = "montant devise prenom nom date\n";
        for ($i = 1; $i <= 5; $i++) {
            $csvContent .= "100 USD John{$i} Doe{$i} 2025-01-0{$i}\n";
        }

        file_put_contents($tempDir . '/data/invoices/test.csv', $csvContent);

        $jsonData = [];
        for ($i = 1; $i <= 5; $i++) {
            $jsonData[] = [
                'montant' => '200',
                'devise'  => 'EUR',
                'nom'     => "Alice Smith{$i}",
                'date'    => "2025-02-0" . ($i)
            ];
        }

        file_put_contents($tempDir . '/data/invoices/test.json', json_encode($jsonData));

        $parameterBagStub = $this->createStub(ParameterBagInterface::class);
        $parameterBagStub->method('get')
            ->with('kernel.project_dir')
            ->willReturn($tempDir);

        $invoiceParser = new InvoiceParser($parameterBagStub);

        $result = $invoiceParser->parseFilesFromFolder('/data/invoices');

        $this->assertCount(10, $result);

        $this->removeDirectory($tempDir);
    }

    public function testParseEmptyCsvReturnsEmptyArray(): void
    {
        $tempDir = sys_get_temp_dir() . '/invoice_parser_test_' . uniqid();
        mkdir($tempDir . '/data/invoices', 0777, true);

        file_put_contents($tempDir . '/data/invoices/empty.csv', '');

        $parameterBagStub = $this->createStub(ParameterBagInterface::class);
        $parameterBagStub->method('get')
            ->with('kernel.project_dir')
            ->willReturn($tempDir);

        $invoiceParser = new InvoiceParser($parameterBagStub);

        $result = $invoiceParser->parseFilesFromFolder('/data/invoices');
        $this->assertEmpty($result);

        $this->removeDirectory($tempDir);
    }

    public function testParseCsvWithWrongNumberOfColumnsThrowsException(): void
    {
        $tempDir = sys_get_temp_dir() . '/invoice_parser_test_' . uniqid();
        mkdir($tempDir . '/data/invoices', 0777, true);

        // Création d'un CSV avec un en-tête à 5 colonnes, mais une ligne avec seulement 4 colonnes.
        $csvContent = "montant devise nom prenom date\n";
        $csvContent .= "100 USD Doe1 John1\n"; // colonne "date" manquante
        file_put_contents($tempDir . '/data/invoices/invalid.csv', $csvContent);

        $parameterBagStub = $this->createStub(ParameterBagInterface::class);
        $parameterBagStub->method('get')
            ->with('kernel.project_dir')
            ->willReturn($tempDir);

        $invoiceParser = new InvoiceParser($parameterBagStub);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("CSV parse error: the row arguments count isn't the same as the header arguments count");

        $invoiceParser->parseFilesFromFolder('/data/invoices');

        $this->removeDirectory($tempDir);
    }

    public function testParseFilesFromFolderWithoutFolder(): void
    {
        $tempDir = sys_get_temp_dir() . '/invoice_parser_test_' . uniqid();

        $parameterBagStub = $this->createStub(ParameterBagInterface::class);
        $parameterBagStub->method('get')
            ->with('kernel.project_dir')
            ->willReturn($tempDir);

        $invoiceParser = new InvoiceParser($parameterBagStub);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("The folder doesn't exist");

        $invoiceParser->parseFilesFromFolder('/data/invoices');

        if (is_dir($tempDir)) {
            $this->removeDirectory($tempDir);
        }
    }

    public function testParseFilesFromFolderWithXmlFile(): void
    {
        $tempDir = sys_get_temp_dir() . '/invoice_parser_test_' . uniqid();
        mkdir($tempDir . '/data/invoices', 0777, true);

        $filePath = $tempDir . '/data/invoices/test.xml';
        $xmlContent = "<invoices><invoice>dummy</invoice></invoices>";
        file_put_contents($filePath, $xmlContent);

        $parameterBagStub = $this->createStub(ParameterBagInterface::class);
        $parameterBagStub->method('get')
            ->with('kernel.project_dir')
            ->willReturn($tempDir);

        $invoiceParser = new InvoiceParser($parameterBagStub);

        $this->expectException(\Exception::class);

        $this->expectExceptionMessage("File parser supports only csv, json");

        try {
            $invoiceParser->parseFilesFromFolder('/data/invoices');
        } finally {
            $this->removeDirectory($tempDir);
        }
    }

}