<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Invoice;
use App\Service\InvoiceParser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InvoiceParserTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private InvoiceParser $parser;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->parser = $container->get(InvoiceParser::class);

        $this->em->getConnection()->executeStatement('DELETE FROM invoice');
    }

    public function testParseJsonInsertsAllInvoices(): void
    {
        $this->parser->parse('data/invoices.json');

        $count = $this->em->getRepository(Invoice::class)->count([]);
        self::assertSame(10, $count, 'Le fichier JSON contient 10 factures, toutes doivent etre persistees.');
    }

    public function testParseCsvInsertsAllInvoices(): void
    {
        $this->parser->parse('data/invoices.csv');

        $count = $this->em->getRepository(Invoice::class)->count([]);
        self::assertSame(10, $count, 'Le fichier CSV contient 10 factures, toutes doivent etre persistees.');
    }

    public function testParseJsonPersistsCorrectData(): void
    {
        $this->parser->parse('data/invoices.json');

        $invoice = $this->em->getRepository(Invoice::class)->findOneBy(['name' => 'John Doe']);
        self::assertNotNull($invoice, 'La facture "John Doe" doit exister.');
        self::assertSame(852.38, $invoice->amount);
        self::assertSame('EUR', $invoice->currency);
    }
}
