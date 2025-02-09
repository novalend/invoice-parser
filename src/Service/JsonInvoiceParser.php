<?php

namespace App\Service;

use App\Factory\InvoiceFactory;
use App\Repository\InvoiceRepository;
use Psr\Log\LoggerInterface;
use App\Service\InvoiceParserInterface;

// Pour appliquer le principe de responsabilité unique (SRP), 
// il serait préférable de diviser la classe InvoiceParser en deux services distincts : 
// - Un service dédié au traitement des fichiers JSON (JsonInvoiceParser).
// - Un service dédié au traitement des fichiers CSV (CsvInvoiceParser).

class JsonInvoiceParser implements InvoiceParserInterface
{
    private InvoiceRepository $invoiceRepository;

    // J’ai appliqué le Singleton Pattern pour que le logger ait une seule instance.
    private static ?LoggerInterface $logger = null;

    public function __construct(InvoiceRepository $invoiceRepository, LoggerInterface $logger)
    {
        $this->invoiceRepository = $invoiceRepository;
        if (self::$logger === null) {
            self::$logger = $logger;
        }
    }

    // j'ai implementer cette methode pour l'injecter dans les fichier de test
    public static function setLogger(LoggerInterface $logger): void
    {
        self::$logger = $logger;
    }

    public function parseFile(string $filePath): void
    {
        $this->parseJsonFile($filePath);
    }

    public function parseJsonFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            self::$logger->error("Le fichier JSON n'existe pas: $filePath");
            throw new \RuntimeException("Le fichier JSON n'existe pas: $filePath");
        }

        $jsonData = file_get_contents($filePath);
        $data = json_decode($jsonData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            self::$logger->error("Erreur de parsing JSON: " . json_last_error_msg()); 
            throw new \RuntimeException("Erreur de parsing JSON: " . json_last_error_msg());
        }

        foreach ($data as $invoiceData) {
            try {             
                $invoice = InvoiceFactory::create($invoiceData['invoice_number'], $invoiceData['date'], (float) $invoiceData['amount']);
                $this->invoiceRepository->save($invoice);
            } catch (\Exception $e) {
                self::$logger->error("Erreur lors de l'insertion de la facture: " . $e->getMessage());
            }
        }
    }
}
