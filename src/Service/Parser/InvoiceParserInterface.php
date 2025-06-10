<?php

namespace App\Service\Parser;

interface InvoiceParserInterface
{
    /**
     * @param string $filePath
     * @return iterable<array{name:string, amount:float, currency:string, date:string}>
     */
    public function parse(string $filePath): iterable;
}
