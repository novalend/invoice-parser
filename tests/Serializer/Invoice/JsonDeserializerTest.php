<?php

declare(strict_types=1);

namespace App\Tests\Serialiser\Invoice;

use App\Entity\Invoice;
use App\Serializer\Invoice\JsonDeserializer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class JsonDeserializerTest extends KernelTestCase
{
    public function testEmptyContent(): void
    {
        $invoices = (new JsonDeserializer())->deserialize('');

        $this->assertEquals([], $invoices);
    }

    public function testDeserialize(): void
    {
        $expectedInvoice1 = (new Invoice())
            ->setAmount(670.43)
            ->setCurrency('EUR')
            ->setDate(new \DateTime('2025-02-03'))
            ->setName('Frank Green')
        ;

        $expectedInvoice2 = (new Invoice())
            ->setAmount(852.38)
            ->setCurrency('USD')
            ->setDate(new \DateTime('2025-02-04'))
            ->setName('John Doe')
        ;

        $expected = [$expectedInvoice1, $expectedInvoice2];

        $invoices = (new JsonDeserializer())->deserialize(file_get_contents('tests/Service/data/invoices.json'));

        $this->assertEquals($expected, $invoices);
    }
}
