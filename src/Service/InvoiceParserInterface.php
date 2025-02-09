<?php

declare(strict_types=1);

namespace App\Service;

interface InvoiceParserInterface
{
    public function parseFile(string $filePath): void;
}