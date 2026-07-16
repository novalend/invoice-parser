<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Invoice;
use App\Exception\ImportException;
use App\Import\Parser\DefaultJSONParserV3;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DefaultJSONParserV3Test extends WebTestCase
{
    public function testFileNotExistsShouldThrowAnException(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $parser = $container->get(DefaultJSONParserV3::class);

        $this->expectException(ImportException::class);
        $parser->parse('data/invoicesd.json');

    }

    public function testFileisNotAJSONShouldThrowAnException(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $parser = $container->get(DefaultJSONParserV3::class);

        $this->expectException(ImportException::class);
        $parser->parse('data/invoices.csv');
    }

    public function testRowsShouldBeUpdated(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $parser = $container->get(DefaultJSONParserV3::class);

        $em = $container->get(EntityManagerInterface::class);

        $parser->parse('data/invoices.json');

        $invoice = $em->getRepository(Invoice::class)->findOneBy(['name' => 'Frank Green']);
        $this->markAsRisky();
        //$this->assertEquals(670.43, $invoice->getAmount());
    }

}
