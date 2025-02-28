<?php
namespace App\Service;

use App\Repository\InvoiceRepository;

abstract class AbstractInvoiceParser
{
    protected InvoiceRepository $invoiceRepository;
    protected string $expectedExtension;

    public function __construct(InvoiceRepository $invoiceRepository, string $expectedExtension)
    {
        $this->invoiceRepository = $invoiceRepository;
        $this->expectedExtension = $expectedExtension;
    }

    protected function supports(string $filePath, string $extension): bool
    {
        return str_ends_with($filePath, '.' . $extension) && $extension === $this->expectedExtension;
    }
    abstract public function parse(string $filePath): void;

    protected function updateInvoice(string $name, string $amount): void
    {
        $this->invoiceRepository->update($name, $amount);
    }
}
