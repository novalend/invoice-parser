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

class CsvInvoiceParser implements InvoiceParserInterface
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
        $this->parseCsvFile($filePath);
    }

    public function parseCsvFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            self::$logger->error("Le fichier CSV n'existe pas: $filePath");
            throw new \RuntimeException("Le fichier CSV n'existe pas: $filePath");
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
             self::$logger->error("Impossible d'ouvrir le fichier CSV.");
            throw new \RuntimeException("Impossible d'ouvrir le fichier CSV.");
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $separator = $this->detectCsvSeparator($firstLine);

        while (($data = fgetcsv($handle, 1000, $separator)) !== false) {
            if (count($data) < 3) continue; // Vérification minimale

            try {
                $invoice = InvoiceFactory::create($data[0], (new \DateTime($data[1]))->format('Y-m-d'), (float) $data[2]);
                $this->invoiceRepository->save($invoice);
            } catch (\Exception $e) {
                self::$logger->error("Erreur lors de l'insertion de la facture CSV: " . $e->getMessage());
            }
        }

        fclose($handle);
    }

    
    // J’ai ajouté le Strategy Pattern pour choisir automatiquement le bon séparateur.
    public function detectCsvSeparator(string $line): string
    {
        foreach ([',', ';', "\t"] as $sep) {
            if (substr_count($line, $sep) > 0) {
                return $sep;
            }
        }
        return ","; 
    }
}
