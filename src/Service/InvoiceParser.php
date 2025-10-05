<?php

declare(strict_types=1);


namespace App\Service;

use App\Repository\InvoiceRepository;
use Doctrine\ORM\EntityManagerInterface;


/**  Cette version du code présente plusieurs problèmes majeurs :
 * Le type de fichier est détecté avec str_contains() au lieu de vérifier l’extension correctement (pathinfo ou str_ends_with).
 * Le parsing du JSON est fait manuellement ligne par ligne, sans json_decode(), ce qui rend le code fragile et non conforme au format JSON.
 * Le code exécute directement des requêtes SQL avec concaténation de variables, ce qui crée un risque d’injection SQL et viole la séparation des responsabilités.
 * Le traitement CSV ne valide pas les colonnes et peut planter sur des données corrompues.
 * Une version corrigée doit utiliser des classes de parser dédiées (JsonParser, CsvParser) et des méthodes sécurisées d’accès à la base.
*/
/**

 * Améliorations :
 * - Respect du principe Open/Closed (OCP)
 * - Repository Pattern au lieu de SQL direct
 * - Validation des données
 * - Sécurité : fini les injections SQL
 */
class InvoiceParser
{
    

    public function __construct(
        
        private readonly EntityManagerInterface $em,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly iterable $parsers)
    {}
      
    public function parse(string $fp): void
    {
  if (!file_exists($fp)) {
            throw new \RuntimeException("File not found: $fp");
        }
    
        $invoices = [];
    
        foreach ($this->parsers as $parser) {
            if ($parser->supports($fp)) {
                $invoices = $parser->parse($fp);
                break;
            }
        }
    
    
        foreach ($invoices as $invoice) {
            if (!empty($invoice['name']) && isset($invoice['amount'])) {
                $this->invoiceRepository->updateAmountByName(
                    $invoice['name'],
                    $invoice['amount']
                );
            }
        }
    
        $this->em->flush();
       
    }
}
