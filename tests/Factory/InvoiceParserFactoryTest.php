<?php

namespace App\Tests\Factory;

use App\Factory\InvoiceParserFactory;
use App\Strategy\JsonParserStrategy;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InvoiceParserFactoryTest extends KernelTestCase {
    private InvoiceParserFactory $factory;

    protected function setUp(): void {
        self::bootKernel();
        $this->factory = self::getContainer()->get(InvoiceParserFactory::class);
    }

    public function testFactoryReturnsRightStrategy(): void {
        $strategy = $this->factory->create('json');
        $this->assertInstanceOf(JsonParserStrategy::class, $strategy);
    }

    public function testCreateThrowsOnUnknownFormat(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->factory->create('xml');
    }
}
