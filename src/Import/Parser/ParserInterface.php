<?php

namespace App\Import\Parser;

use App\Exception\ImportException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.parser')]
interface ParserInterface
{

    /**
     * @throws ImportException
     */
    public function parse(string $filename): void;
}