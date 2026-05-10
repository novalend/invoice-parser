<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Invoice;
use App\Exception\UnsupportedInvoiceFormatException;
use App\Service\InvoiceParser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InvoiceParserTest extends KernelTestCase
{
    private const JSON_FILE = 'data/invoices.json';
    private const CSV_FILE = 'data/invoices.csv';
    private const UNSUPPORTED_FILE = 'data/invoices.xml';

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
        $expected = count(json_decode(file_get_contents(self::JSON_FILE), true));

        $this->parser->parse(self::JSON_FILE);

        $count = $this->em->getRepository(Invoice::class)->count([]);
        self::assertSame($expected, $count, 'Toutes les factures du JSON doivent etre persistees.');
    }

    public function testParseCsvInsertsAllInvoices(): void
    {
        $expected = count(file(self::CSV_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

        $this->parser->parse(self::CSV_FILE);

        $count = $this->em->getRepository(Invoice::class)->count([]);
        self::assertSame($expected, $count, 'Toutes les factures du CSV doivent etre persistees.');
    }

    public function testParseJsonPersistsCorrectData(): void
    {
        $this->parser->parse(self::JSON_FILE);

        $invoice = $this->em->getRepository(Invoice::class)->findOneBy(['name' => 'John Doe']);
        self::assertNotNull($invoice, 'La facture "John Doe" doit exister.');
        self::assertSame(852.38, $invoice->amount);
        self::assertSame('EUR', $invoice->currency);
    }

    public function testParseThrowsOnUnsupportedFormat(): void
    {
        $this->expectException(UnsupportedInvoiceFormatException::class);

        $this->parser->parse(self::UNSUPPORTED_FILE);
    }
}
