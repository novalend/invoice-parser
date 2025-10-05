<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Repository\InvoiceRepository;
use App\Service\InvoiceParser;
use App\Service\Parser\CsvParser;
use App\Service\Parser\JsonParser;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour InvoiceParser (version refactorisée)
 * 
 * Utilise les vrais fichiers du projet :
 * - data/invoices.json
 * - data/invoices.csv
 */
class InvoiceParserTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private InvoiceRepository $invoiceRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->invoiceRepository = $this->createMock(InvoiceRepository::class);
    }

    /**
     * Test parsing JSON avec le vrai fichier du projet
     */
    public function testParseJson(): void
    {
        // Le repository doit être appelé (nombre dépend du fichier)
        $this->invoiceRepository
            ->expects($this->atLeastOnce())
            ->method('updateAmountByName');

        // flush() doit être appelé
        $this->entityManager->expects($this->once())->method('flush');

        // Exécuter le parsing avec le vrai fichier
        $parser = new InvoiceParser(
            $this->entityManager,
            $this->invoiceRepository,
            [new JsonParser(), new CsvParser()]
        );
        $parser->parse('data/invoices.json');
    }

    /**
     * Test parsing CSV avec le vrai fichier du projet
     */
    public function testParseCsv(): void
    {
        $this->invoiceRepository
            ->expects($this->atLeastOnce())
            ->method('updateAmountByName');

        $this->entityManager->expects($this->once())->method('flush');

        $parser = new InvoiceParser(
            $this->entityManager,
            $this->invoiceRepository,
            [new JsonParser(), new CsvParser()]
        );
        $parser->parse('data/invoices.csv');
    }

    /**
     * Test fichier inexistant lève une exception
     */
    public function testParseNonExistentFile(): void
    {
        $this->expectException(\RuntimeException::class);

        $parser = new InvoiceParser(
            $this->entityManager,
            $this->invoiceRepository,
            [new JsonParser(), new CsvParser()]
        );
        $parser->parse('data/fichier_inexistant.json');
    }

    /**
     * Test fichier vide ne fait aucune mise à jour
     */
    public function testParseEmptyFile(): void
    {
        // Créer un fichier JSON vide temporaire
        $tempFile = tempnam(sys_get_temp_dir(), 'test') . '.json';
        file_put_contents($tempFile, '[]');

        // Aucune mise à jour ne doit être faite
        $this->invoiceRepository
            ->expects($this->never())
            ->method('updateAmountByName');

        $this->entityManager
            ->expects($this->never())
            ->method('flush');

        $parser = new InvoiceParser(
            $this->entityManager,
            $this->invoiceRepository,
            [new JsonParser(), new CsvParser()]
        );
        $parser->parse($tempFile);

        unlink($tempFile);
    }

    /**
     * Test format non supporté (XML) ne fait rien
     */
    public function testUnsupportedFormat(): void
    {
        // Créer un fichier XML temporaire
        $tempFile = tempnam(sys_get_temp_dir(), 'test') . '.xml';
        file_put_contents($tempFile, '<root><invoice>test</invoice></root>');

        // Aucune mise à jour ne doit être faite
        $this->invoiceRepository
            ->expects($this->never())
            ->method('updateAmountByName');

        $this->entityManager
            ->expects($this->never())
            ->method('flush');

        $parser = new InvoiceParser(
            $this->entityManager,
            $this->invoiceRepository,
            [new JsonParser(), new CsvParser()]
        );
        $parser->parse($tempFile);

        unlink($tempFile);
    }
}