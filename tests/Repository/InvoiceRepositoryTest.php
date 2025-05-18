<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Invoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InvoiceRepositoryTest extends KernelTestCase
{
    public function testRepositoryIsAccessible(): void
    {
        self::bootKernel();
        $repo = static::getContainer()->get('doctrine')->getRepository(Invoice::class);
        $this->assertInstanceOf(\App\Repository\InvoiceRepository::class, $repo);
    }
}
