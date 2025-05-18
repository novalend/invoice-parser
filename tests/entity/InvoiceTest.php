<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Invoice;
use PHPUnit\Framework\TestCase;

class InvoiceTest extends TestCase
{
    public function testCanInstantiateInvoice(): void
    {
        $invoice = new Invoice();
        $invoice->name = 'Alice';
        $invoice->amount = 100.0;
        $invoice->currency = 'EUR';

        $this->assertSame('Alice', $invoice->name);
        $this->assertSame(100.0, $invoice->amount);
        $this->assertSame('EUR', $invoice->currency);
    }
}
